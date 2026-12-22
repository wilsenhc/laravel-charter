<?php

declare(strict_types=1);

use App\Jobs\RecordApplicationBuildStatJob;
use App\Mcp\Servers\CharterServer;
use App\Mcp\Tools\BuildApplicationTool;
use Illuminate\Support\Facades\Queue;

describe('build-application tool', function () {
    describe('validation', function () {
        test('name is required', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'services' => ['redis'],
            ]);

            $response->assertHasErrors();
            $response->assertHasErrors(['An application name is required']);
        });

        test('services default to none', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
            ]);

            $response->assertOk();
            $response->assertSee('services:');
        });

        test('rejects invalid name', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'invalid name!',
                'services' => ['redis'],
            ]);

            $response->assertHasErrors();
            $response->assertHasErrors(['letters, numbers, dashes, and underscores']);
        });

        test('rejects invalid service name', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['invalid-service'],
            ]);

            $response->assertHasErrors();
        });

        test('rejects legacy service names', function (string $environment, string $service) {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'environment' => $environment,
                'services' => [$service],
            ]);

            $response->assertHasErrors();
            $response->assertHasErrors(['Invalid service name']);
        })->with([
            'pgsql on lerd' => ['lerd', 'pgsql'],
            'mongodb on lerd' => ['lerd', 'mongodb'],
            'minio on lerd' => ['lerd', 'minio'],
            'mailtrap-local on sail' => ['sail', 'mailtrap-local'],
        ]);

        test('rejects none with other services', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['none', 'redis'],
            ]);

            $response->assertHasErrors();
            $response->assertHasErrors(['Cannot use "none" with other services']);
        });

        test('rejects invalid frontend', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'frontend' => 'invalid',
            ]);

            $response->assertHasErrors();
        });

        test('rejects invalid auth provider', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'auth' => 'invalid-auth',
            ]);

            $response->assertHasErrors();
        });

        test('rejects invalid testing framework', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'testing' => 'invalid',
            ]);

            $response->assertHasErrors();
        });

        test('rejects invalid javascript runtime', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'javascript' => 'invalid',
            ]);

            $response->assertHasErrors();
        });

        test('rejects invalid php version', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'php' => '7.4',
            ]);

            $response->assertHasErrors();
        });

        test('rejects invalid language', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'language' => 'python',
                'services' => ['none'],
            ]);

            $response->assertHasErrors();
        });

        test('rejects php-only options for rust and go', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'language' => 'rust',
                'services' => ['none'],
                'frontend' => 'vue',
            ]);

            $response->assertHasErrors();
            $response->assertHasErrors(['only supported for PHP applications']);
        });

        test('accepts lerd services for rust and go', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'language' => 'go',
                'services' => ['redis'],
            ]);

            $response->assertOk();
            $response->assertSee('- redis');
        });

        test('rejects invalid database driver', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'database' => 'invalid-db',
            ]);

            $response->assertHasErrors();
        });

        test('rejects invalid teams value', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'teams' => 'not-a-boolean',
            ]);

            $response->assertHasErrors();
        });

        test('rejects invalid boost value', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'boost' => 'not-a-boolean',
            ]);

            $response->assertHasErrors();
        });

        test('rejects invalid custom starter kit url', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'using' => 'not-a-url',
            ]);

            $response->assertHasErrors();
        });

        test('requires a url for a custom starter kit', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['none'],
                'frontend' => 'custom',
            ]);

            $response->assertHasErrors(['A URL is required when using a custom starter kit']);
        });
    });

    test('generates a build script for a valid request', function () {
        Queue::fake();

        $response = CharterServer::tool(BuildApplicationTool::class, [
            'name' => 'my-app',
            'services' => ['postgres', 'redis'],
        ]);

        $response->assertOk();
        $response->assertSee('laravel new "my-app"');
    });

    test('builds rust without requiring services', function () {
        Queue::fake();

        $response = CharterServer::tool(BuildApplicationTool::class, [
            'name' => 'my-app',
            'language' => 'rust',
            'javascript' => 'bun',
        ]);

        $response->assertOk();
        $response->assertSee('npx --yes giget@2 gh:laravel/rust#0.x');
        $response->assertSee('bun install');
        $response->assertDontSee('sail:install');
    });

    test('builds go with npm by default', function () {
        Queue::fake();

        $response = CharterServer::tool(BuildApplicationTool::class, [
            'name' => 'my-app',
            'language' => 'go',
        ]);

        $response->assertOk();
        $response->assertSee('npx --yes giget@2 gh:laravel/go#0.x');
        $response->assertSee('go run .');
    });

    describe('environments', function () {
        test('builds a sail application with services and a database', function () {
            Queue::fake();

            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'environment' => 'sail',
                'services' => ['redis'],
                'database' => 'postgres',
                'devcontainer' => true,
            ]);

            $response->assertOk();
            $response->assertSee('sail:install --with=redis,pgsql');
            $response->assertSee('--devcontainer');
        });

        test('builds sail rust without services', function () {
            Queue::fake();

            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'environment' => 'sail',
                'language' => 'rust',
            ]);

            $response->assertOk();
            $response->assertSee('rust:1-bookworm');
        });

        test('rejects services and databases for sail rust and go', function (string $language, array $options) {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'environment' => 'sail',
                'language' => $language,
                ...$options,
            ]);

            $response->assertHasErrors(['do not support services or a database driver']);
        })->with([
            'rust services' => ['rust', ['services' => ['redis']]],
            'go database' => ['go', ['database' => 'postgres']],
        ]);

        test('rejects a lerd-only service on sail', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'environment' => 'sail',
                'services' => ['kafka'],
            ]);

            $response->assertHasErrors(['Supported Sail services']);
        });

        test('rejects a sail-only database on lerd', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'environment' => 'lerd',
                'database' => 'sqlsrv',
            ]);

            $response->assertHasErrors(['Invalid database driver']);
        });

        test('rejects devcontainer outside sail', function () {
            $response = CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'devcontainer' => true,
            ]);

            $response->assertHasErrors(['only supported for Sail applications']);
        });
    });

    describe('stats', function () {
        test('records stats with all options', function () {
            Queue::fake();

            CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'environment' => 'sail',
                'services' => ['postgres', 'redis'],
                'frontend' => 'react',
                'auth' => 'laravel',
                'testing' => 'pest',
                'javascript' => 'bun',
                'php' => '8.5',
                'database' => 'postgres',
                'teams' => true,
                'boost' => true,
            ]);

            Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->data['environment'] === 'sail'
                && $job->data['language'] === 'php'
                && $job->data['php_version'] === '8.5'
                && $job->data['starter_kit'] === 'react'
                && $job->data['custom_starter_kit'] === false
                && $job->data['javascript_runtime'] === 'bun'
                && $job->data['auth_provider'] === 'laravel'
                && $job->data['testing_framework'] === 'pest'
                && $job->data['teams'] === true
                && $job->data['boost'] === true
                && $job->data['devcontainer'] === false
                && $job->data['no_node'] === false
                && $job->data['livewire_class_components'] === false
                && $job->data['database_driver'] === 'postgres'
                && $job->data['mcp_source'] === 'mcp'
                && $job->services === ['postgres', 'redis']);
        });

        test('records defaults when no options provided', function () {
            Queue::fake();

            CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['none'],
            ]);

            Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->data['environment'] === 'lerd'
                && $job->data['language'] === 'php'
                && $job->data['php_version'] === '8.5'
                && $job->data['starter_kit'] === 'none'
                && $job->data['custom_starter_kit'] === false
                && $job->data['javascript_runtime'] === null
                && $job->data['auth_provider'] === 'laravel'
                && $job->data['testing_framework'] === 'pest'
                && $job->data['teams'] === false
                && $job->data['boost'] === false
                && $job->data['devcontainer'] === false
                && $job->data['no_node'] === false
                && $job->data['livewire_class_components'] === false
                && $job->data['database_driver'] === null
                && $job->data['mcp_source'] === 'mcp'
                && $job->services === ['none']);
        });

        test('records custom starter kit flag', function () {
            Queue::fake();

            CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'services' => ['redis'],
                'frontend' => 'custom',
                'using' => 'https://example.com/kit',
            ]);

            Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->data['custom_starter_kit'] === true
                && $job->data['starter_kit'] === 'custom'
                && $job->data['mcp_source'] === 'mcp');
        });

        test('records rust without php-only values', function () {
            Queue::fake();

            CharterServer::tool(BuildApplicationTool::class, [
                'name' => 'my-app',
                'language' => 'rust',
                'javascript' => 'bun',
            ]);

            Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->data['language'] === 'rust'
                && $job->data['php_version'] === null
                && $job->data['starter_kit'] === null
                && $job->data['testing_framework'] === null
                && $job->data['auth_provider'] === null
                && $job->data['javascript_runtime'] === 'bun'
                && $job->data['mcp_source'] === 'mcp'
                && $job->services === ['none']);
        });
    });
});
