<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Environment;
use App\Enums\Service;
use Illuminate\Support\Facades\Blade;

class BuildApplicationScriptAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data): string
    {
        $name = $data['name'];
        $environment = is_string($data['environment'] ?? null)
            ? (Environment::tryFrom($data['environment']) ?? Environment::default())
            : Environment::default();

        $language = in_array($data['language'] ?? 'php', $environment->languages(), true)
            ? ($data['language'] ?? 'php')
            : 'php';

        $services = $data['services'] ?? ['none'];
        $services = is_array($services) ? $services : [$services];
        $database = (string) ($data['database'] ?? 'none');

        $nativeServices = [];
        $databaseFromServices = null;

        foreach ($services as $service) {
            if (! is_string($service)) {
                continue;
            }

            $normalized = Service::fromInput(trim($service));

            if (! $normalized instanceof Service) {
                continue;
            }

            if ($normalized->isDatabase()) {
                $databaseFromServices ??= $normalized->value;

                continue;
            }

            $native = $normalized->native($environment);

            if ($native !== null) {
                $nativeServices[] = $native;
            }
        }

        if ($database === 'none' && $databaseFromServices !== null) {
            $database = $databaseFromServices;
        }

        if ($database !== 'none') {
            $native = Service::fromInput($database)?->native($environment);

            if ($native !== null) {
                $nativeServices[] = $native;
            }
        }

        $nativeServices = array_values(array_unique($nativeServices));

        $javascript = in_array($data['javascript'] ?? null, ['npm', 'pnpm', 'bun', 'yarn'], true)
            ? $data['javascript']
            : 'npm';

        $installCmd = match ($javascript) {
            'bun' => 'bun install',
            'pnpm' => 'pnpm install',
            'yarn' => 'yarn install',
            default => 'npm install',
        };

        $buildCmd = match ($javascript) {
            'bun' => 'bun run build',
            'pnpm' => 'pnpm run build',
            'yarn' => 'yarn build',
            default => 'npm run build',
        };

        $devCmd = match ($javascript) {
            'bun' => 'bun run dev',
            'pnpm' => 'pnpm run dev',
            'yarn' => 'yarn dev',
            default => 'npm run dev',
        };

        $stub = resource_path('stubs/'.$environment->stub($language));

        if ($language !== 'php') {
            $variables = [
                'name' => $name,
                'javascript' => $javascript,
                'installCmd' => $installCmd,
            ];

            if ($environment === Environment::SAIL) {
                return Blade::render(
                    (string) file_get_contents($stub),
                    $variables + [
                        'buildCmd' => $buildCmd,
                        'devCmd' => $devCmd,
                    ],
                );
            }

            $framework = $language === 'rust' ? 'laravel-rust' : 'laravel-go';
            $proxyCommand = $language === 'rust' ? 'cargo run -- serve' : 'go run .';
            $migrateCommand = $language === 'rust' ? 'cargo run -- migrate' : 'go run . migrate';
            $runtimeLabel = $language === 'rust' ? 'Rust 1.99+' : 'Go 1.27+';

            return Blade::render(
                (string) file_get_contents($stub),
                $variables + [
                    'services' => $nativeServices,
                    'framework' => $framework,
                    'proxyCommand' => $proxyCommand,
                    'proxyPort' => 8000,
                    'migrateCommand' => $migrateCommand,
                    'runtimeLabel' => $runtimeLabel,
                ],
            );
        }

        $frontend = $data['frontend'] ?? 'none';
        $auth = $data['auth'] ?? 'laravel';
        $testing = $data['testing'] ?? 'pest';
        $using = $data['using'] ?? null;
        $teams = (bool) ($data['teams'] ?? false);
        $boost = (bool) ($data['boost'] ?? false);
        $livewireClassComponents = (bool) ($data['livewire-class-components'] ?? false);
        $devcontainer = (bool) ($data['devcontainer'] ?? false);
        $php = $data['php'] ?? $environment->phpVersions()[0] ?? '8.5';

        $frontendFlag = ($frontend && $frontend !== 'none' && $frontend !== 'custom')
            ? "--{$frontend}"
            : null;

        if ($frontendFlag === '--livewire' && $livewireClassComponents) {
            $frontendFlag = '--livewire --livewire-class-components';
        }

        $authFlag = $auth && $auth !== 'laravel' ? "--{$auth}" : null;
        $testFramework = $testing ? "--{$testing}" : null;
        $usingFlag = is_string($using) && $using !== ''
            ? '--using="'.str_replace(['\\', '"', '$', '`'], ['\\\\', '\\"', '\\$', '\\`'], $using).'"'
            : null;
        $teamsFlag = $teams ? '--teams' : null;
        $boostFlag = $boost ? '--boost' : '--no-boost';

        $baseOptions = array_filter([
            $frontendFlag,
            $authFlag,
            $testFramework,
            $usingFlag,
            $teamsFlag,
            $boostFlag,
        ]);

        if ($environment === Environment::SAIL) {
            $databaseDriver = Service::fromInput($database)?->native($environment) ?? $database;

            return Blade::render(
                (string) file_get_contents($stub),
                [
                    'name' => $name,
                    'options' => implode(' ', array_filter([
                        ...$baseOptions,
                        $frontend !== 'custom' ? '--no-node' : null,
                        $database !== 'none' ? "--database={$databaseDriver}" : null,
                    ])),
                    'with' => $nativeServices === [] ? 'none' : implode(',', $nativeServices),
                    'php' => $php,
                    'services' => $nativeServices === [] ? 'none' : implode(' ', $nativeServices),
                    'devcontainer' => $devcontainer ? '--devcontainer' : '',
                    'isCustomStarterKit' => $frontend === 'custom',
                    'installCmd' => $installCmd,
                    'devCmd' => $devCmd,
                ],
            );
        }

        $options = implode(' ', [...$baseOptions, '--no-interaction', '--no-node']);

        return Blade::render(
            (string) file_get_contents($stub),
            [
                'name' => $name,
                'options' => $options,
                'php' => $php,
                'services' => $nativeServices,
                'javascript' => $javascript,
                'packageManager' => $javascript,
                'installCmd' => $installCmd,
                'jsRuntime' => $javascript === 'bun' ? 'bun' : null,
            ],
        );
    }
}
