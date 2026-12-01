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
#[Description('Generates a bash script that scaffolds a new Laravel application with Laravel Sail. Accepts project name, PHP version, Docker services, starter kit, authentication, testing framework, JavaScript runtime, database driver, and feature flags like teams, Boost, devcontainer, and no-node. Returns a ready-to-run script.')]
#[IsReadOnly]
class BuildApplicationTool extends Tool
{
    use DetectsMcpSource;

    public function handle(Request $request, BuildApplicationScriptAction $buildScript): Response
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'alpha_dash'],
            'services' => ['required', 'array'],
            'services.*' => ['string', 'in:'.implode(',', [...BuildOptions::AVAILABLE_SERVICES->values(), 'none'])],
            'frontend' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_STARTER_KITS->values())],
            'auth' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_AUTH_PROVIDERS->values())],
            'testing' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values())],
            'javascript' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values())],
            'php' => ['nullable', 'string', 'in:'.implode(',', BuildOptions::AVAILABLE_PHP_VERSIONS->values())],
            'database' => ['nullable', 'string', 'in:'.implode(',', [...BuildOptions::AVAILABLE_DATABASE_DRIVERS->values(), 'none'])],
            'teams' => ['nullable', 'boolean'],
            'boost' => ['nullable', 'boolean'],
            'no-node' => ['nullable', 'boolean'],
            'devcontainer' => ['nullable', 'boolean'],
            'livewire-class-components' => ['nullable', 'boolean'],
            'using' => ['nullable', 'string', 'url'],
        ], [
            'name.required' => 'An application name is required (alpha_dash characters only).',
            'name.alpha_dash' => 'The application name may only contain letters, numbers, dashes, and underscores.',
            'services.required' => 'At least one service must be specified.',
            'services.*.in' => 'Invalid service name. Supported services are: '.implode(', ', BuildOptions::AVAILABLE_SERVICES->values()).' or "none".',
            'frontend.in' => 'Invalid starter kit. Supported kits are: '.implode(', ', BuildOptions::AVAILABLE_STARTER_KITS->values()).'.',
            'auth.in' => 'Invalid auth provider. Supported providers are: '.implode(', ', BuildOptions::AVAILABLE_AUTH_PROVIDERS->values()).'.',
            'testing.in' => 'Invalid testing framework. Supported frameworks are: '.implode(', ', BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values()).'.',
            'javascript.in' => 'Invalid JavaScript runtime. Supported runtimes are: '.implode(', ', BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values()).'.',
            'php.in' => 'Invalid PHP version. Supported versions are: '.implode(', ', BuildOptions::AVAILABLE_PHP_VERSIONS->values()).'.',
            'database.in' => 'Invalid database driver. Supported drivers are: '.implode(', ', BuildOptions::AVAILABLE_DATABASE_DRIVERS->values()).' or "none".',
        ]);

        $data = $validated;

        if (in_array('none', $data['services'] ?? [], true) && count($data['services']) > 1) {
            return Response::error('Cannot use "none" with other services.');
        }

        $mcpSource = $this->detectMcpSource();
        $data['mcp_source'] = $mcpSource;

        $script = $buildScript($data);

        RecordApplicationBuildStatJob::dispatch(
            data: [
                'php_version' => $data['php'] ?? '8.5',
                'starter_kit' => $data['frontend'] ?? 'none',
                'custom_starter_kit' => ($data['frontend'] ?? 'none') === 'custom',
                'javascript_runtime' => $data['javascript'] ?? null,
                'auth_provider' => $data['auth'] ?? 'laravel',
                'testing_framework' => $data['testing'] ?? 'pest',
                'teams' => $data['teams'] ?? false,
                'boost' => $data['boost'] ?? false,
                'devcontainer' => $data['devcontainer'] ?? false,
                'no_node' => $data['no-node'] ?? false,
                'livewire_class_components' => $data['livewire-class-components'] ?? false,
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
            'services' => $schema->array()
                ->items($schema->string()->description('A Docker service name.'))
                ->description('Docker services to include (e.g. mysql, pgsql, redis, meilisearch, mailpit, selenium, etc.).')
                ->enum([BuildOptions::AVAILABLE_SERVICES->values()])
                ->default([]),
            'frontend' => $schema->string()
                ->description('The starter kit to use.')
                ->enum(BuildOptions::AVAILABLE_STARTER_KITS->values())
                ->default('none'),
            'auth' => $schema->string()
                ->description('The authentication provider.')
                ->enum(BuildOptions::AVAILABLE_AUTH_PROVIDERS->values())
                ->default('laravel'),
            'testing' => $schema->string()
                ->description('The testing framework.')
                ->enum(BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values())
                ->default('pest'),
            'javascript' => $schema->string()
                ->description('The JavaScript runtime / package manager.')
                ->enum(BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values()),
            'php' => $schema->string()
                ->description('The PHP version for Sail.')
                ->enum(BuildOptions::AVAILABLE_PHP_VERSIONS->values())
                ->default('8.5'),
            'database' => $schema->string()
                ->description('The default database driver.')
                ->enum([...BuildOptions::AVAILABLE_DATABASE_DRIVERS->values(), 'none'])
                ->default('none'),
            'teams' => $schema->boolean()
                ->description('Include Laravel teams support.')
                ->default(false),
            'boost' => $schema->boolean()
                ->description('Install Laravel Boost for AI-powered MCP helpers.')
                ->default(false),
            'no-node' => $schema->boolean()
                ->description('Skip Node.js installation.')
                ->default(false),
            'devcontainer' => $schema->boolean()
                ->description('Generate a Devcontainer configuration.')
                ->default(false),
            'livewire-class-components' => $schema->boolean()
                ->description('Use Livewire class components instead of single-file components (only applies when frontend is livewire).')
                ->default(false),
            'using' => $schema->string()
                ->description('URL for a custom starter kit (only used when frontend is "custom").')
                ->format('uri'),
        ];
    }
}
