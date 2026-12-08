<?php

declare(strict_types=1);

use App\Enums\BuildOptions;
use Illuminate\Support\Facades\File;

test('generates the TypeScript build options file', function () {
    $relative = 'storage/framework/testing/build-options';
    $path = base_path($relative);

    File::deleteDirectory($path);

    $this->artisan('generate:build-options', ['--output' => $relative])
        ->assertExitCode(0);

    $file = $path.'/index.ts';

    expect(File::exists($file))->toBeTrue();

    $content = File::get($file);

    expect($content)
        ->toContain('export const availableLanguages = [')
        ->toContain("'rust'")
        ->toContain('export const availableServices = [')
        ->toContain("'redis'")
        ->toContain('export const availablePhpVersions = [')
        ->toContain("'".BuildOptions::AVAILABLE_PHP_VERSIONS->values()[0]."'")
        ->toContain('export const serviceLabels = {')
        ->toContain("'mongo': 'MongoDB'")
        ->toContain('export const serviceGroups = {')
        ->toContain("'cache': ['redis'")
        ->toContain('export const databaseLabels = {')
        ->toContain('export function serviceLabel(service: string): string');

    File::deleteDirectory($path);
});
