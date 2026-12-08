<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BuildOptions;
use Illuminate\Support\Facades\Blade;

class BuildApplicationScriptAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data): string
    {
        $name = $data['name'];
        $language = in_array($data['language'] ?? 'php', ['php', 'rust', 'go'], true)
            ? ($data['language'] ?? 'php')
            : 'php';

        $services = $data['services'] ?? ['none'];
        $services = is_array($services) ? $services : [$services];
        $database = BuildOptions::normalizeDatabase((string) ($data['database'] ?? 'none'));

        $lerdServices = [];
        $databaseFromServices = null;

        foreach ($services as $service) {
            if (! is_string($service)) {
                continue;
            }

            $normalized = BuildOptions::normalizeService(trim($service));

            if ($normalized === null || $normalized === 'none') {
                continue;
            }

            if (BuildOptions::isDatabaseService($normalized)) {
                $databaseFromServices ??= $normalized;

                continue;
            }

            $lerdServices[] = $normalized;
        }

        if ($database === 'none' && $databaseFromServices !== null) {
            $database = $databaseFromServices;
        }

        if ($database !== 'none' && $database !== 'sqlite') {
            $lerdServices[] = $database;
        }

        $lerdServices = array_values(array_unique($lerdServices));

        $javascript = in_array($data['javascript'] ?? null, ['npm', 'pnpm', 'bun', 'yarn'], true)
            ? $data['javascript']
            : 'npm';

        $installCmd = match ($javascript) {
            'bun' => 'bun install',
            'pnpm' => 'pnpm install',
            'yarn' => 'yarn install',
            default => 'npm install',
        };

        if ($language !== 'php') {
            $framework = $language === 'rust' ? 'laravel-rust' : 'laravel-go';
            $proxyCommand = $language === 'rust' ? 'cargo run -- serve' : 'go run .';
            $migrateCommand = $language === 'rust' ? 'cargo run -- migrate' : 'go run . migrate';
            $runtimeLabel = $language === 'rust' ? 'Rust 1.99+' : 'Go 1.27+';

            return Blade::render(
                (string) file_get_contents(resource_path("stubs/build-application-{$language}.sh")),
                [
                    'name' => $name,
                    'javascript' => $javascript,
                    'installCmd' => $installCmd,
                    'services' => $lerdServices,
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
        $php = $data['php'] ?? '8.5';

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

        $options = implode(' ', array_filter([
            $frontendFlag,
            $authFlag,
            $testFramework,
            $usingFlag,
            $teamsFlag,
            $boostFlag,
            '--no-node',
            '--no-interaction',
        ]));

        return Blade::render(
            (string) file_get_contents(resource_path('stubs/build-application-php.sh')),
            [
                'name' => $name,
                'options' => $options,
                'php' => $php,
                'services' => $lerdServices,
                'javascript' => $javascript,
                'packageManager' => $javascript,
                'installCmd' => $installCmd,
                'jsRuntime' => $javascript === 'bun' ? 'bun' : null,
            ],
        );
    }
}
