<?php

declare(strict_types=1);

use App\Actions\BuildApplicationScriptAction;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

test('generates a lerd build script for minimal input', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['postgres', 'redis'],
    ]);

    expect($script)
        ->toContain('lerd --version')
        ->toContain('lerd composer global require laravel/installer')
        ->toContain('laravel new "my-app"')
        ->toContain('--pest')
        ->toContain('--no-boost')
        ->toContain('--no-node')
        ->toContain('--no-interaction')
        ->toContain('php_version: "8.5"')
        ->toContain('- postgres')
        ->toContain('- redis')
        ->toContain('lerd link')
        ->toContain('lerd restart')
        ->toContain('lerd setup --skip-open')
        ->toContain('lerd worker list')
        ->toContain('lerd worker start')
        ->toContain('scaffold_status')
        ->toContain('The partial scaffold was kept')
        ->toContain('--no-interaction < /dev/null')
        ->not->toContain('sail')
        ->not->toContain('--database=')
        ->not->toContain('--php=')
        ->not->toContain('--devcontainer');
});

test('pins the scaffold php version in a temporary directory', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['none'],
        'php' => '8.4',
    ]);

    expect($script)
        ->toContain('mktemp -d')
        ->toContain('.php-version')
        ->toContain('printf \'%s\\n\' "8.4"')
        ->toContain('php_version: "8.4"');
});

test('includes all flags when all options provided', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'database' => 'postgres',
        'frontend' => 'vue',
        'php' => '8.5',
        'testing' => 'pest',
        'javascript' => 'bun',
        'boost' => true,
        'teams' => true,
        'livewire-class-components' => true,
    ]);

    expect($script)
        ->toContain('--vue')
        ->toContain('--pest')
        ->toContain('--boost')
        ->toContain('--teams')
        ->toContain('js_runtime: bun')
        ->toContain('bun install')
        ->toContain('rm -f package-lock.json');
});

test('defaults to no-boost', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
    ]);

    expect($script)
        ->toContain('--no-boost')
        ->not->toContain(' --boost');
});

test('npm does not add a package manager conversation', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'javascript' => 'npm',
    ]);

    expect($script)
        ->not->toContain('js_runtime:')
        ->not->toContain('bun install')
        ->not->toContain('pnpm install')
        ->not->toContain('yarn install');
});

test('custom starter kit uses --using without node images', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'frontend' => 'custom',
        'using' => 'https://example.com/kit',
    ]);

    expect($script)
        ->toContain('--using="https://example.com/kit"')
        ->not->toContain('--custom')
        ->not->toContain('node-binaries')
        ->not->toContain('node:24-slim');
});

test('livewire with class components adds both flags', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'frontend' => 'livewire',
        'livewire-class-components' => true,
    ]);

    expect($script)->toContain('--livewire --livewire-class-components');
});

test('livewire without class components does not add modifier', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'frontend' => 'livewire',
    ]);

    expect($script)
        ->toContain('--livewire')
        ->not->toContain('--livewire-class-components');
});

test('no-node is always passed to the laravel cli', function (array $extra) {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        ...$extra,
    ]);

    expect($script)->toContain('--no-node');
})->with([
    'default' => [[]],
    'frontend none' => [['frontend' => 'none']],
    'starter kit' => [['frontend' => 'vue', 'javascript' => 'bun']],
    'custom kit' => [['frontend' => 'custom', 'using' => 'https://example.com/kit']],
]);

test('database is written as a lerd service and not a laravel flag', function (string $driver, string $service) {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'database' => $driver,
    ]);

    expect($script)
        ->toContain('- '.$service)
        ->not->toContain('--database=');
})->with([
    ['mysql', 'mysql'],
    ['mariadb', 'mariadb'],
    ['postgres', 'postgres'],
    ['postgres-pgvector', 'postgres-pgvector'],
    ['postgres-timescaledb', 'postgres-timescaledb'],
]);

test('sqlite adds no service', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'database' => 'sqlite',
    ]);

    expect($script)
        ->toContain('- redis')
        ->not->toContain('- sqlite');
});

test('drops legacy and unknown service names', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['pgsql', 'mongodb', 'mongo', 'mailtrap-local', 'minio', 'oracle', 'redis'],
    ]);

    expect($script)
        ->toContain('- redis')
        ->toContain('- mongo')
        ->not->toContain('- pgsql')
        ->not->toContain('- mongodb')
        ->not->toContain('- mailtrap-local')
        ->not->toContain('- minio')
        ->not->toContain('- oracle');
});

test('maps the mongo service to mongodb for sail', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'environment' => 'sail',
        'services' => ['mongo'],
    ]);

    expect($script)
        ->toContain('--with=mongodb')
        ->toContain('sail pull mongodb');
});

test('none as only service writes an empty service list', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['none'],
    ]);

    expect($script)
        ->toContain('services:')
        ->not->toContain('- none')
        ->not->toContain('- mysql')
        ->not->toContain('- postgres');
});

test('teams flag is added when true', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'teams' => true,
    ]);

    expect($script)->toContain('--teams');
});

test('teams flag is omitted by default', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
    ]);

    expect($script)->not->toContain('--teams');
});

test('auth flags are added correctly', function (string $auth, string $flag) {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'auth' => $auth,
    ]);

    expect($script)->toContain("--{$flag}");
})->with([
    ['no-authentication', 'no-authentication'],
    ['workos', 'workos'],
]);

test('testing flags are added correctly', function (string $testing) {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'testing' => $testing,
    ]);

    expect($script)->toContain("--{$testing}");
})->with(['pest', 'phpunit']);

test('starter kits produce correct flags', function (string $kit, string $flag) {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'frontend' => $kit,
    ]);

    expect($script)->toContain("--{$flag}");
})->with([
    ['react', 'react'],
    ['vue', 'vue'],
    ['svelte', 'svelte'],
    ['livewire', 'livewire'],
]);

test('javascript runtime sets the install command', function (string $runtime, string $installCmd) {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['redis'],
        'javascript' => $runtime,
    ]);

    if ($runtime === 'npm') {
        expect($script)->not->toContain('npm install');
    } else {
        expect($script)->toContain($installCmd);
    }
})->with([
    ['npm', 'npm install'],
    ['pnpm', 'pnpm install'],
    ['bun', 'bun install'],
    ['yarn', 'yarn install'],
]);

test('rust uses lerd and a host proxy', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'rust-app',
        'language' => 'rust',
        'services' => ['redis'],
        'database' => 'postgres',
        'javascript' => 'bun',
    ]);

    expect($script)
        ->toContain('npx --yes giget@2 gh:laravel/rust#0.x "rust-app" < /dev/null')
        ->toContain('framework: laravel-rust')
        ->toContain('proxy:')
        ->toContain('command: cargo run -- serve')
        ->toContain('port: 8000')
        ->toContain('- redis')
        ->toContain('- postgres')
        ->toContain('lerd link --yes')
        ->toContain('lerd restart')
        ->toContain('lerd setup --skip-open')
        ->toContain('lerd worker start')
        ->toContain('cargo run -- migrate')
        ->not->toContain('AnyTransaction')
        ->not->toContain('laravel_rust_version')
        ->not->toContain('migration.tmp')
        ->toContain('bun install')
        ->not->toContain('sail')
        ->not->toContain('rust:1-bookworm');
});

test('go uses lerd and a host proxy', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'go-app',
        'language' => 'go',
        'services' => ['meilisearch'],
        'database' => 'mysql',
        'javascript' => 'npm',
    ]);

    expect($script)
        ->toContain('npx --yes giget@2 gh:laravel/go#0.x "go-app" < /dev/null')
        ->toContain('framework: laravel-go')
        ->toContain('proxy:')
        ->toContain('command: go run .')
        ->toContain('port: 8000')
        ->toContain('- meilisearch')
        ->toContain('- mysql')
        ->toContain('lerd link --yes')
        ->toContain('lerd restart')
        ->toContain('lerd setup --skip-open')
        ->toContain('lerd worker start')
        ->toContain('go run . migrate')
        ->not->toContain('sail')
        ->not->toContain('golang:1.27-bookworm');
});

test('rendered application scripts are valid shell', function (array $data) {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'services' => ['none'],
        ...$data,
    ]);

    $path = tempnam(sys_get_temp_dir(), 'charter-script-');
    file_put_contents($path, $script);

    $process = new Process(['sh', '-n', $path]);
    $process->run();

    File::delete($path);

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput());
})->with([
    'php' => [['language' => 'php']],
    'rust' => [['language' => 'rust', 'javascript' => 'pnpm']],
    'go' => [['language' => 'go', 'javascript' => 'yarn']],
    'sail php' => [['environment' => 'sail']],
    'sail rust' => [['environment' => 'sail', 'language' => 'rust', 'javascript' => 'pnpm']],
    'sail go' => [['environment' => 'sail', 'language' => 'go', 'javascript' => 'bun']],
    'sail custom starter kit' => [['environment' => 'sail', 'frontend' => 'custom', 'using' => 'https://example.com/kit']],
]);

test('generates a sail build script for php', function () {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'environment' => 'sail',
        'services' => ['redis', 'mailpit'],
        'database' => 'postgres',
        'php' => '8.4',
        'devcontainer' => true,
    ]);

    expect($script)
        ->toContain('Docker is not running.')
        ->toContain('laravel new my-app')
        ->toContain('sail:install --with=redis,mailpit,pgsql --php=8.4 --devcontainer')
        ->toContain('--database=pgsql')
        ->toContain('sail build')
        ->toContain('laravel new my-app --pest --no-boost --no-node --database=pgsql ;')
        ->toContain('./vendor/bin/sail npm install')
        ->toContain('./vendor/bin/sail npm run dev')
        ->not->toContain('lerd ');
});

test('generates sail scripts for rust and go', function (string $language, string $marker) {
    $script = app(BuildApplicationScriptAction::class)([
        'name' => 'my-app',
        'environment' => 'sail',
        'language' => $language,
        'javascript' => 'bun',
    ]);

    expect($script)
        ->toContain($marker)
        ->toContain('Docker is not running.')
        ->toContain('bun install')
        ->toContain('bun run build')
        ->not->toContain('lerd ');
})->with([
    ['rust', 'rust:1-bookworm'],
    ['go', 'golang:1.27-bookworm'],
]);
