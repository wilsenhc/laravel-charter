<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Actions\BuildApplicationScriptAction;
use App\Enums\BuildOptions;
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
#[Description('Generates a bash script that scaffolds a new Laravel application for PHP, Rust, or Go with Lerd. All languages accept Lerd services, a database driver, and a JavaScript package manager. PHP applications also accept a starter kit, authentication, testing framework, PHP version, and feature flags. Returns a ready-to-run script.')]
#[IsReadOnly]
class BuildApplicationTool extends Tool
{
    use DetectsMcpSource;

    public function handle(Request $request, BuildApplicationScriptAction $buildScript): Response
    {
        $arguments = $request->toArray();
        $language = $request->get('language', 'php');
        $language = is_string($language) ? $language : 'php';
        $javascript = $request->get('javascript');
        $javascript = is_string($javascript) ? $javascript : ($language === 'php' ? null : 'npm');

        $services = $request->get('services', ['none']);
        $services = is_array($services) ? $services : [$services];
        $services = array_values(array_filter(array_map(
            static function (mixed $service): ?string {
                if (! is_string($service)) {
                    return null;
                }

                $service = trim($service);

                return BuildOptions::LEGACY_SERVICE_ALIASES[$service] ?? $service;
            },
            $services,
        ), static fn (?string $service): bool => $service !== null && $service !== ''));

        if ($services === []) {
            $services = ['none'];
        }

        $database = $request->get('database', 'none');
        $database = is_string($database) ? BuildOptions::normalizeDatabase($database) : 'none';

        $request->merge([
            'language' => $language,
            'javascript' => $javascript,
            'services' => $services,
            'database' => $database,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'alpha_dash'],
            'language' => ['required', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_LANGUAGES->values())],
            'services' => ['required', 'array'],
            'services.*' => ['string', 'in:'.implode(',', BuildOptions::acceptedServiceNames())],
            'frontend' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_STARTER_KITS->values())],
            'auth' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_AUTH_PROVIDERS->values())],
            'testing' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values())],
            'javascript' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values())],
            'php' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_PHP_VERSIONS->values())],
            'database' => ['nullable', 'string', 'in:'.implode(',', [...BuildOptions::AVAILABLE_DATABASE_DRIVERS->values(), 'none'])],
            'teams' => ['nullable', 'boolean'],
            'boost' => ['nullable', 'boolean'],
            'livewire-class-components' => ['nullable', 'boolean'],
            'using' => ['nullable', 'string', 'url'],
        ], [
            'name.required' => 'An application name is required (alpha_dash characters only).',
            'name.alpha_dash' => 'The application name may only contain letters, numbers, dashes, and underscores.',
            'services.required' => 'At least one service must be specified.',
            'services.*.in' => 'Invalid service name. Supported Lerd services are: '.implode(', ', BuildOptions::AVAILABLE_SERVICES->values()).' or "none".',
            'frontend.in' => 'Invalid starter kit. Supported kits are: '.implode(', ', BuildOptions::AVAILABLE_STARTER_KITS->values()).'.',
            'auth.in' => 'Invalid auth provider. Supported providers are: '.implode(', ', BuildOptions::AVAILABLE_AUTH_PROVIDERS->values()).'.',
            'testing.in' => 'Invalid testing framework. Supported frameworks are: '.implode(', ', BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values()).'.',
            'javascript.in' => 'Invalid JavaScript runtime. Supported runtimes are: '.implode(', ', BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values()).'.',
            'php.in' => 'Invalid PHP version. Supported versions are: '.implode(', ', BuildOptions::AVAILABLE_PHP_VERSIONS->values()).'.',
            'database.in' => 'Invalid database driver. Supported drivers are: '.implode(', ', BuildOptions::AVAILABLE_DATABASE_DRIVERS->values()).' or "none".',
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
            ] as $field) {
                if (array_key_exists($field, $arguments)) {
                    return Response::error("The {$field} option is only supported for PHP applications.");
                }
            }
        }

        $mcpSource = $this->detectMcpSource();
        $data['mcp_source'] = $mcpSource;

        $script = $buildScript($data);

        RecordApplicationBuildStatJob::dispatch(
            data: $isPhp
                ? [
                    'language' => $data['language'],
                    'php_version' => $data['php'] ?? '8.5',
                    'starter_kit' => $data['frontend'] ?? 'none',
                    'custom_starter_kit' => ($data['frontend'] ?? 'none') === 'custom',
                    'javascript_runtime' => $data['javascript'] ?? null,
                    'auth_provider' => $data['auth'] ?? 'laravel',
                    'testing_framework' => $data['testing'] ?? 'pest',
                    'teams' => $data['teams'] ?? false,
                    'boost' => $data['boost'] ?? false,
                    'devcontainer' => false,
                    'no_node' => false,
                    'livewire_class_components' => $data['livewire-class-components'] ?? false,
                    'database_driver' => isset($data['database']) && $data['database'] !== 'none' ? $data['database'] : null,
                    'mcp_source' => $mcpSource,
                ]
                : [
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
            'language' => $schema->string()
                ->description('The application language: php, rust, or go.')
                ->enum(BuildOptions::AVAILABLE_LANGUAGES->values())
                ->default('php'),
            'services' => $schema->array()
                ->items($schema->string()->description('A Lerd service name.'))
                ->description('Lerd services to include (e.g. redis, meilisearch, mailpit, rabbitmq, selenium). Database families belong in "database".')
                ->enum(BuildOptions::AVAILABLE_SERVICES->values())
                ->default([]),
            'database' => $schema->string()
                ->description('The primary database driver. Lerd provisions the matching service.')
                ->enum([...BuildOptions::AVAILABLE_DATABASE_DRIVERS->values(), 'none'])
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
                ->description('The PHP version for the Lerd site (PHP only).')
                ->enum(BuildOptions::AVAILABLE_PHP_VERSIONS->values())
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
            'using' => $schema->string()
                ->description('URL for a custom starter kit (PHP only, only used when frontend is "custom").')
                ->format('uri'),
        ];
    }
}
