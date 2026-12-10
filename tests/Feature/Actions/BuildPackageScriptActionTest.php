<?php

declare(strict_types=1);

use App\Actions\BuildPackageScriptAction;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

test('generates a build script for minimal input', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
    ]);

    expect($script)
        ->toContain('lerd --version')
        ->toContain('lerd composer global require laravel/installer')
        ->toContain('set -- "my-package"')
        ->toContain('laravel package "$@" --no-interaction')
        ->toContain('--no-interaction < /dev/null')
        ->toContain('.php-version')
        ->not->toContain('lerd link')
        ->not->toContain('--config')
        ->not->toContain('sail');
});

test('includes all feature flags when all features provided', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
        'features' => ['config', 'routes', 'views', 'translations', 'migrations', 'assets', 'commands', 'facade', 'boost-skill'],
    ]);

    expect($script)
        ->toContain('--config')
        ->toContain('--routes')
        ->toContain('--views')
        ->toContain('--translations')
        ->toContain('--migrations')
        ->toContain('--assets')
        ->toContain('--commands')
        ->toContain('--facade')
        ->toContain('--boost-skill');
});

test('no features are added by default', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
    ]);

    expect($script)
        ->not->toContain('--config')
        ->not->toContain('--routes')
        ->not->toContain('--views');
});

test('single feature can be included', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
        'features' => ['views'],
    ]);

    expect($script)->toContain('--views');
});

test('includes all metadata fields', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
        'author_name' => 'John Doe',
        'author_email' => 'john@example.com',
        'package_name' => 'vendor/my-package',
        'package_name_human' => 'My Package',
        'package_description' => 'A great package',
        'vendor_namespace' => 'Vendor',
        'class_name' => 'MyPackage',
    ]);

    expect($script)
        ->toContain('set -- "$@" --author-name="John Doe"')
        ->toContain('set -- "$@" --author-email="john@example.com"')
        ->toContain('set -- "$@" --package-name="vendor/my-package"')
        ->toContain('set -- "$@" --package-name-human="My Package"')
        ->toContain('set -- "$@" --package-description="A great package"')
        ->toContain('set -- "$@" --vendor-namespace="Vendor"')
        ->toContain('set -- "$@" --class-name="MyPackage"');
});

test('metadata fields are omitted by default', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
    ]);

    expect($script)
        ->not->toContain('--author-name')
        ->not->toContain('--author-email')
        ->not->toContain('--package-name')
        ->not->toContain('--vendor-namespace');
});

test('metadata values are quoted for the shell', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
        'author_name' => 'x; touch /tmp/charter-pwned; #',
        'package_description' => "O'Brien's package",
    ]);

    expect($script)
        ->toContain('set -- "$@" --author-name="x; touch /tmp/charter-pwned; #"')
        ->toContain('set -- "$@" --package-description="O\'Brien\'s package"')
        ->not->toContain('--author-name=x;');
});

test('metadata values escape double quotes, dollars and backticks', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
        'author_name' => 'a"b $HOME `id`',
    ]);

    expect($script)->toContain('set -- "$@" --author-name="a\"b \$HOME \`id\`"');
});

test('metadata quoting keeps the script valid shell', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
        'author_name' => 'x; touch /tmp/charter-pwned; #',
        'package_description' => "a 'quoted' description",
        'vendor_namespace' => '$(whoami)',
    ]);

    $path = tempnam(sys_get_temp_dir(), 'charter-package-');
    file_put_contents($path, $script);

    $process = new Process(['sh', '-n', $path]);
    $process->run();

    File::delete($path);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput());
});

test('php versions pin the scaffold container', function (string $php) {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
        'php' => $php,
    ]);

    expect($script)->toContain('printf \'%s\\n\' "'.$php.'"');
})->with(['8.5', '8.4', '8.3']);

test('all options work together', function () {
    $script = app(BuildPackageScriptAction::class)([
        'name' => 'my-package',
        'features' => ['config', 'routes', 'views'],
        'author_name' => 'John',
        'php' => '8.4',
    ]);

    expect($script)
        ->toContain('--config')
        ->toContain('--routes')
        ->toContain('--views')
        ->toContain('set -- "$@" --author-name="John"')
        ->toContain('printf \'%s\\n\' "8.4"');
});
