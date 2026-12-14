<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Actions\BuildApplicationScriptAction;
use App\Enums\BuildOptions;
use App\Enums\Environment;
use App\Jobs\RecordApplicationBuildStatJob;
use App\Mcp\Traits\DetectsMcpSource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('build-application')]
#[Description('Generates a bash script that scaffolds a new Laravel application for PHP, Rust, or Go with Lerd or Sail. Lerd supports environment services and a database driver for every language; Sail supports them for PHP only. All languages accept a JavaScript package manager. PHP applications also accept a starter kit, authentication, testing framework, PHP version, and feature flags. Returns a ready-to-run script.')]
#[IsReadOnly]
class BuildApplicationTool extends Tool
{
    use DetectsMcpSource;

    public function handle(Request $request, BuildApplicationScriptAction $buildScript): Response
    {
        $arguments = $request->toArray();
        $environment = $request->get('environment', Environment::default()->value);
        $environment = is_string($environment) ? $environment : Environment::default()->value;
        $environmentOptions = Environment::tryFrom($environment) ?? Environment::default();
        $language = $request->get('language', 'php');
        $language = is_string($language) ? $language : 'php';
        $javascript = $request->get('javascript');
        $javascript = is_string($javascript) ? $javascript : ($language === 'php' ? null : 'npm');

        $services = $request->get('services', ['none']);
        $services = is_array($services) ? $services : [$services];
        $services = array_values(array_filter(array_map(
            static fn (mixed $service): ?string => is_string($service) ? trim($service) : null,
            $services,
        ), static fn (?string $service): bool => $service !== null && $service !== ''));

        if ($services === []) {
            $services = ['none'];
        }

        $database = $request->get('database', 'none');
        $database = is_string($database) ? $database : 'none';

        $request->merge([
            'environment' => $environment,
            'language' => $language,
            'javascript' => $javascript,
            'services' => $services,
            'database' => $database,
            'devcontainer' => $environmentOptions === Environment::SAIL && (bool) $request->get('devcontainer', false),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'alpha_dash'],
            'environment' => ['required', 'string', 'in:'.implode(',', Environment::values())],
            'language' => ['required', 'string', 'in:'.implode(',', $environmentOptions->languages())],
            'services' => ['required', 'array'],
            'services.*' => ['string', 'in:'.implode(',', $environmentOptions->acceptedServiceNames())],
            'frontend' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_STARTER_KITS->values())],
            'auth' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_AUTH_PROVIDERS->values())],
            'testing' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values())],
            'javascript' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values())],
            'php' => ['nullable', 'string', 'in:'.implode(',', $environmentOptions->phpVersions())],
            'database' => ['nullable', 'string', 'in:'.implode(',', [...$environmentOptions->databaseDrivers(), 'none'])],
            'teams' => ['nullable', 'boolean'],
            'boost' => ['nullable', 'boolean'],
            'livewire-class-components' => ['nullable', 'boolean'],
            'devcontainer' => ['nullable', 'boolean'],
            'using' => ['required_if:frontend,custom', 'nullable', 'string', 'url'],
        ], [
            'name.required' => 'An application name is required (alpha_dash characters only).',
            'name.alpha_dash' => 'The application name may only contain letters, numbers, dashes, and underscores.',
            'environment.in' => 'Invalid environment. Supported environments are: '.implode(', ', Environment::values()).'.',
            'services.required' => 'At least one service must be specified.',
            'services.*.in' => 'Invalid service name. Supported '.$environmentOptions->label().' services are: '.implode(', ', $environmentOptions->serviceNames()).' or "none".',
            'frontend.in' => 'Invalid starter kit. Supported kits are: '.implode(', ', BuildOptions::AVAILABLE_STARTER_KITS->values()).'.',
            'auth.in' => 'Invalid auth provider. Supported providers are: '.implode(', ', BuildOptions::AVAILABLE_AUTH_PROVIDERS->values()).'.',
            'testing.in' => 'Invalid testing framework. Supported frameworks are: '.implode(', ', BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values()).'.',
            'javascript.in' => 'Invalid JavaScript runtime. Supported runtimes are: '.implode(', ', BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values()).'.',
            'php.in' => 'Invalid PHP version. Supported versions are: '.implode(', ', $environmentOptions->phpVersions()).'.',
            'database.in' => 'Invalid database driver. Supported drivers are: '.implode(', ', $environmentOptions->databaseDrivers()).' or "none".',
            'using.required_if' => 'A URL is required when using a custom starter kit.',
        ]);

        $data = $validated;
        $isPhp = $data['language'] === 'php';

        if (in_array('none', $data['services'] ?? [], true) && count($data['services']) > 1) {
            return Response::error('Cannot use "none" with other services.');
        }

        if (! $isPhp) {
            foreach ([
                'frontend',
                'auth',
                'testing',
                'php',
                'using',
                'teams',
                'boost',
                'livewire-class-components',
                'devcontainer',
            ] as $field) {
                if (array_key_exists($field, $arguments)) {
                    return Response::error("The {$field} option is only supported for PHP applications.");
                }
            }
        }

        if (array_key_exists('devcontainer', $arguments) && $environmentOptions !== Environment::SAIL) {
            return Response::error('The devcontainer option is only supported for Sail applications.');
        }

        if (! $isPhp && $environmentOptions === Environment::SAIL
            && ($data['services'] !== ['none'] || $data['database'] !== 'none')) {
            return Response::error('Sail Rust and Go applications do not support services or a database driver. Use Lerd or choose PHP.');
        }

        $mcpSource = $this->detectMcpSource();
        $data['mcp_source'] = $mcpSource;

        $script = $buildScript($data);

        RecordApplicationBuildStatJob::dispatch(
            data: $isPhp
                ? [
                    'environment' => $data['environment'],
                    'language' => $data['language'],
                    'php_version' => $data['php'] ?? '8.5',
                    'starter_kit' => $data['frontend'] ?? 'none',
                    'custom_starter_kit' => ($data['frontend'] ?? 'none') === 'custom',
                    'javascript_runtime' => $data['javascript'] ?? null,
                    'auth_provider' => $data['auth'] ?? 'laravel',
                    'testing_framework' => $data['testing'] ?? 'pest',
                    'teams' => $data['teams'] ?? false,
                    'boost' => $data['boost'] ?? false,
                    'devcontainer' => $data['devcontainer'] ?? false,
                    'no_node' => false,
                    'livewire_class_components' => $data['livewire-class-components'] ?? false,
                    'database_driver' => isset($data['database']) && $data['database'] !== 'none' ? $data['database'] : null,
                    'mcp_source' => $mcpSource,
                ]
                : [
                    'environment' => $data['environment'],
                    'language' => $data['language'],
                    'php_version' => null,
                    'starter_kit' => null,
                    'custom_starter_kit' => false,
                    'javascript_runtime' => $data['javascript'],
                    'auth_provider' => null,
                    'testing_framework' => null,
                    'teams' => false,
                    'boost' => false,
                    'devcontainer' => false,
                    'no_node' => false,
                    'livewire_class_components' => false,
                    'database_driver' => isset($data['database']) && $data['database'] !== 'none' ? $data['database'] : null,
                    'mcp_source' => $mcpSource,
                ],
            services: $data['services'],
        );

        return Response::text($script);
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()
                ->description('The name of the Laravel application (alpha_dash characters only).')
                ->required(),
            'environment' => $schema->string()
                ->description('The local development environment: lerd (default) or sail.')
                ->enum(Environment::values())
                ->default(Environment::default()->value),
            'language' => $schema->string()
                ->description('The application language: php, rust, or go.')
                ->enum(Environment::allLanguages())
                ->default('php'),
            'services' => $schema->array()
                ->items($schema->string()
                    ->description('A service name supported by the selected environment.')
                    ->enum([...Environment::allServiceNames(), 'none']))
                ->description('Services to include (e.g. redis, meilisearch, mailpit, rabbitmq, selenium). Database families belong in "database". Sail supports services for PHP only.')
                ->default([]),
            'database' => $schema->string()
                ->description('The primary database driver. The environment provisions the matching service. Sail supports databases for PHP only.')
                ->enum([...Environment::allDatabaseDrivers(), 'none'])
                ->default('none'),
            'frontend' => $schema->string()
                ->description('The starter kit to use (PHP only).')
                ->enum(BuildOptions::AVAILABLE_STARTER_KITS->values())
                ->default('none'),
            'auth' => $schema->string()
                ->description('The authentication provider (PHP only).')
                ->enum(BuildOptions::AVAILABLE_AUTH_PROVIDERS->values())
                ->default('laravel'),
            'testing' => $schema->string()
                ->description('The testing framework (PHP only).')
                ->enum(BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values())
                ->default('pest'),
            'javascript' => $schema->string()
                ->description('The JavaScript runtime / package manager.')
                ->enum(BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values()),
            'php' => $schema->string()
                ->description('The PHP version for the site (PHP only).')
                ->enum(Environment::allPhpVersions())
                ->default('8.5'),
            'teams' => $schema->boolean()
                ->description('Include Laravel teams support (PHP only).')
                ->default(false),
            'boost' => $schema->boolean()
                ->description('Install Laravel Boost for AI-powered MCP helpers (PHP only).')
                ->default(false),
            'livewire-class-components' => $schema->boolean()
                ->description('Use Livewire class components instead of single-file components (PHP only, only applies when frontend is livewire).')
                ->default(false),
            'devcontainer' => $schema->boolean()
                ->description('Publish a devcontainer configuration (Sail only, PHP only).')
                ->default(false),
            'using' => $schema->string()
                ->description('URL for a custom starter kit (PHP only, only used when frontend is "custom").')
                ->format('uri'),
        ];
    }
}
