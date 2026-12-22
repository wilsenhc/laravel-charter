<?php

declare(strict_types=1);

use App\Jobs\RecordApplicationBuildStatJob;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

describe('index', function () {
    test('renders the build application page', function () {
        $this->get(route('build.application.index', ['locale' => 'en']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Build/Application')
                    ->has('url')
                    ->where('url', fn (string $url) => str_starts_with($url, 'http')),
            );
    });

    test('preselects supported options from query parameters', function () {
        $this->get(route('build.application.index', ['locale' => 'en', 'services' => 'postgres,redis', 'database' => 'postgres', 'frontend' => 'none', 'php' => '8.4', 'language' => 'php', 'boost' => '1']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Build/Application')
                    ->has('presets')
                    ->where('presets.language', 'php')
                    ->where('presets.services', ['postgres', 'redis'])
                    ->where('presets.database', 'postgres')
                    ->where('presets.frontend', 'none')
                    ->where('presets.php', '8.4')
                    ->where('presets.boost', true),
            );
    });

    test('keeps shared presets for rust and go', function () {
        $this->get(route('build.application.index', ['locale' => 'en', 'language' => 'rust', 'services' => 'postgres', 'frontend' => 'vue', 'javascript' => 'bun']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Build/Application')
                    ->where('presets.language', 'rust')
                    ->where('presets.javascript', 'bun')
                    ->where('presets.services', ['postgres'])
                    ->missing('presets.frontend'),
            );
    });

    test('ignores unsupported preset values', function () {
        $this->get(route('build.application.index', ['locale' => 'en', 'services' => 'oracle', 'database' => 'bogus', 'frontend' => 'ember', 'php' => '7.9']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Build/Application')
                    ->has('presets')
                    ->where('presets', []),
            );
    });

    test('keeps a preset database when services are preselected', function () {
        $this->get(route('build.application.index', ['locale' => 'en', 'services' => 'postgres,redis', 'database' => 'postgres']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Build/Application')
                    ->has('presets')
                    ->where('presets.database', 'postgres'),
            );
    });
});

describe('show', function () {
    test('returns the build script for a valid request', function () {
        $response = $this->get('/application/build?name=my-app&services=postgres,redis');

        $response->assertSuccessful();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->assertSee('laravel new "my-app"', false);
    });

    test('uses php by default', function () {
        $response = $this->get('/application/build?name=my-app&services=none');

        $response->assertSuccessful();
        $response->assertSee('php_version: "8.5"', false);
        $response->assertDontSee('--rust');
        $response->assertDontSee('--go');
    });

    test('builds a rust application without php options', function () {
        $response = $this->get('/application/build?name=my-app&language=rust&javascript=bun');

        $response->assertSuccessful();
        $response->assertSee('npx --yes giget@2 gh:laravel/rust#0.x', false);
        $response->assertSee('bun install');
        $response->assertSee('cargo run -- serve', false);
        $response->assertDontSee('sail:install');
        $response->assertDontSee('--php=');
    });

    test('builds a go application and defaults to npm', function () {
        $response = $this->get('/application/build?name=my-app&language=go');

        $response->assertSuccessful();
        $response->assertSee('npx --yes giget@2 gh:laravel/go#0.x', false);
        $response->assertSee('go.mod');
        $response->assertSee('go run .', false);
    });

    test('does not accept an invalid language', function () {
        $response = $this->get('/application/build?name=my-app&language=python');

        $response->assertStatus(400);
        $response->assertSee('Invalid language', false);
    });

    test('does not accept php-only options for rust or go', function () {
        $response = $this->get('/application/build?name=my-app&language=rust&frontend=vue&services=redis&php=8.5');

        $response->assertStatus(400);
        $response->assertSee('only supported for PHP applications', false);
        $response->assertDontSee('Sail services');
    });

    test('allows none as the only service', function () {
        $response = $this->get('/application/build?name=my-app&services=none');

        $response->assertSuccessful();
        $response->assertSee('services:', false);
        $response->assertDontSee('- none');
    });

    test('accepts the mailpit service', function () {
        $response = $this->get('/application/build?name=my-app&services=mailpit');

        $response->assertSuccessful();
        $response->assertSee('- mailpit');
    });

    test('does not accept none with other services', function () {
        $response = $this->get('/application/build?name=my-app&services=none,redis');

        $response->assertStatus(400);
        $response->assertSee('Invalid service name', false);
    });

    test('does not accept invalid services', function () {
        $response = $this->get('/application/build?name=my-app&services=invalid-service');

        $response->assertStatus(400);
        $response->assertSee('Invalid service name', false);
    });

    test('does not accept legacy service names', function (string $environment, string $service) {
        $response = $this->get("/application/build?name=my-app&environment={$environment}&services={$service}");

        $response->assertStatus(400);
        $response->assertSee('Invalid service name', false);
    })->with([
        'pgsql on lerd' => ['lerd', 'pgsql'],
        'mongodb on lerd' => ['lerd', 'mongodb'],
        'minio on lerd' => ['lerd', 'minio'],
        'mailtrap-local on sail' => ['sail', 'mailtrap-local'],
    ]);

    test('does not accept invalid javascript runtimes', function () {
        $response = $this->get('/application/build?name=my-app&javascript=invalid-runtime');

        $response->assertStatus(400);
        $response->assertSee('Invalid JavaScript runtime', false);
    });

    test('does not accept invalid auth provider', function () {
        $response = $this->get('/application/build?name=my-app&auth=invalid-auth');

        $response->assertStatus(400);
        $response->assertSee('Invalid authentication provider', false);
    });

    test('does not accept invalid php version', function () {
        $response = $this->get('/application/build?name=my-app&php=7.4');

        $response->assertStatus(400);
        $response->assertSee('Invalid PHP version', false);
    });

    test('does not accept an invalid environment', function () {
        $response = $this->get('/application/build?name=my-app&environment=bogus');

        $response->assertStatus(400);
        $response->assertSee('Invalid environment', false);
    });

    test('does not accept sql server on lerd', function () {
        $response = $this->get('/application/build?name=my-app&database=sqlsrv');

        $response->assertStatus(400);
        $response->assertSee('SQL Server is not a Lerd service', false);
    });

    test('does not accept devcontainer outside sail', function () {
        $response = $this->get('/application/build?name=my-app&devcontainer=1');

        $response->assertStatus(400);
        $response->assertSee('devcontainer option is only supported for Sail', false);
    });

    test('accepts sql server and devcontainer on sail', function () {
        $response = $this->get('/application/build?name=my-app&environment=sail&database=sqlsrv&devcontainer=1');

        $response->assertOk();
        $response->assertSee('sail:install', false);
        $response->assertSee('--devcontainer', false);
        $response->assertSee('--database=sqlsrv', false);
    });

    test('does not accept invalid database driver', function () {
        $response = $this->get('/application/build?name=my-app&database=invalid-db');

        $response->assertStatus(400);
        $response->assertSee('Invalid database driver', false);
    });

    test('custom starter kit url is required when using custom frontend', function () {
        $response = $this->get('/application/build?name=my-app&frontend=custom');

        $response->assertStatus(400);
        $response->assertSee('A valid URL is required when using a custom starter kit', false);
    });

    test('does not accept invalid custom starter kit url', function () {
        $response = $this->get('/application/build?name=my-app&frontend=custom&using=not-a-url');

        $response->assertStatus(400);
        $response->assertSee('Invalid custom starter kit URL', false);
    });

    test('does not accept invalid application name', function () {
        $response = $this->get('/application/build?name=invalid.name');

        $response->assertStatus(400);
        $response->assertSee('Invalid application name', false);
    });

    test('application name is required', function () {
        $response = $this->get('/application/build?services=redis');

        $response->assertStatus(400);
        $response->assertSee('Invalid application name', false);
    });

    test('application name is sanitized in the error output', function () {
        $response = $this->get('/application/build?name=evil$(whoami)evil');

        $response->assertStatus(400);
        $response->assertDontSee('$(whoami)', false);
    });

    test('stores anonymous stats on build request', function () {
        Queue::fake();

        $this->withHeader('User-Agent', 'curl/8.5')
            ->get('/application/build?name=my-app&services=redis,postgres&frontend=react&javascript=bun&auth=laravel&testing=pest&php=8.5&boost&database=postgres');

        Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->data['environment'] === 'lerd'
            && $job->data['language'] === 'php'
            && $job->data['php_version'] === '8.5'
            && $job->data['starter_kit'] === 'react'
            && $job->data['custom_starter_kit'] === false
            && $job->data['javascript_runtime'] === 'bun'
            && $job->data['auth_provider'] === 'laravel'
            && $job->data['testing_framework'] === 'pest'
            && $job->data['teams'] === false
            && $job->data['boost'] === true
            && $job->data['devcontainer'] === false
            && $job->data['no_node'] === false
            && $job->data['livewire_class_components'] === false
            && $job->data['database_driver'] === 'postgres'
            && $job->data['mcp_source'] === 'web');
    });

    test('stores services in pivot table', function () {
        Queue::fake();

        $this->withHeader('User-Agent', 'curl/8.5')
            ->get('/application/build?name=my-app&services=redis,postgres');

        Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->services === ['redis', 'postgres']);
    });

    test('does not store name or custom url or ip', function () {
        Queue::fake();

        $this->withHeader('User-Agent', 'curl/8.5')
            ->get('/application/build?name=my-secret-app&services=redis&frontend=custom&using=https://example.com/kit');

        Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->data['custom_starter_kit'] === true
            && $job->data['starter_kit'] === 'custom'
            && $job->data['mcp_source'] === 'web');
    });

    test('stores rust builds without php-only values', function () {
        Queue::fake();

        $this->withHeader('User-Agent', 'curl/8.5')
            ->get('/application/build?name=my-app&language=rust&javascript=bun');

        Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->data['language'] === 'rust'
            && $job->data['php_version'] === null
            && $job->data['starter_kit'] === null
            && $job->data['testing_framework'] === null
            && $job->data['auth_provider'] === null
            && $job->data['javascript_runtime'] === 'bun'
            && $job->services === ['none']);
    });

    test('stores none services without pivot entries', function () {
        Queue::fake();

        $this->withHeader('User-Agent', 'curl/8.5')
            ->get('/application/build?name=my-app&services=none');

        Queue::assertPushed(RecordApplicationBuildStatJob::class, fn (RecordApplicationBuildStatJob $job) => $job->services === ['none']);
    });

    describe('user agent filtering', function () {
        test('does not dispatch job for browser requests', function () {
            Queue::fake();

            $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/134.0.0.0 Safari/537.36')
                ->get('/application/build?name=my-app');

            Queue::assertNotPushed(RecordApplicationBuildStatJob::class);
        });

        test('does not dispatch job for browser-based crawler requests', function () {
            Queue::fake();

            $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
                ->get('/application/build?name=my-app');

            Queue::assertNotPushed(RecordApplicationBuildStatJob::class);
        });

        test('dispatches job for curl requests', function () {
            Queue::fake();

            $this->withHeader('User-Agent', 'curl/8.5.0')
                ->get('/application/build?name=my-app');

            Queue::assertPushed(RecordApplicationBuildStatJob::class);
        });

        test('dispatches job for empty user agent header', function () {
            Queue::fake();

            $this->withHeader('User-Agent', '')
                ->get('/application/build?name=my-app');

            Queue::assertPushed(RecordApplicationBuildStatJob::class);
        });
    });
});
