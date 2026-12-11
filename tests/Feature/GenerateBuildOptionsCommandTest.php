<?php

declare(strict_types=1);

use App\Enums\Environment;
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
        ->toContain('export const availableEnvironments = [')
        ->toContain("'lerd'")
        ->toContain("export const defaultEnvironment = 'lerd'")
        ->toContain('export const environmentOptions = {')
        ->toContain('languages: [')
        ->toContain("'rust'")
        ->toContain('services: [')
        ->toContain("'redis'")
        ->toContain("'clickhouse'")
        ->toContain("'phpmyadmin'")
        ->toContain('phpVersions: [')
        ->toContain("'".Environment::default()->phpVersions()[0]."'")
        ->toContain('export const serviceLabels = {')
        ->toContain("'mongodb': 'MongoDB'")
        ->toContain("'redis': 'Redis'")
        ->toContain("'valkey': 'Valkey'")
        ->toContain("'mailpit': 'Mailpit'")
        ->toContain('export const serviceGroups = {')
        ->toContain("'cache': ['redis'")
        ->toContain("'admin': [")
        ->toContain('export const databaseLabels = {')
        ->toContain("'postgres-pgvector': 'PostgreSQL + pgvector'")
        ->toContain("'postgres-timescaledb': 'PostgreSQL + TimescaleDB'")
        ->toContain('export function serviceLabel(service: string): string');

    File::deleteDirectory($path);
});
