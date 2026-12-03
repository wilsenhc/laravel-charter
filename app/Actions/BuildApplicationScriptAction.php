<?php

declare(strict_types=1);

namespace App\Actions;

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
        $servicesArray = $data['services'] ?? ['none'];
        $frontend = $data['frontend'] ?? 'none';
        $auth = $data['auth'] ?? 'laravel';
        $testing = $data['testing'] ?? 'pest';
        $javascript = $data['javascript'] ?? null;
        $using = $data['using'] ?? null;
        $teams = $data['teams'] ?? false;
        $php = $data['php'] ?? '8.5';
        $database = $data['database'] ?? 'none';
        $boost = $data['boost'] ?? false;
        $noNode = $data['no-node'] ?? false;
        $devcontainer = $data['devcontainer'] ?? false;
        $livewireClassComponents = $data['livewire-class-components'] ?? false;

        $packageManager = in_array($javascript, ['npm', 'pnpm', 'bun', 'yarn'], true)
            ? $javascript
            : 'npm';

        $packageInstall = match ($packageManager) {
            'bun' => 'bun install',
            'pnpm' => 'pnpm install',
            'yarn' => 'yarn install',
            default => 'npm install',
        };

        $packageBuild = match ($packageManager) {
            'bun' => 'bun run build',
            'pnpm' => 'pnpm run build',
            'yarn' => 'yarn build',
            default => 'npm run build',
        };

        $packageDev = match ($packageManager) {
            'bun' => 'bun run dev',
            'pnpm' => 'pnpm run dev',
            'yarn' => 'yarn dev',
            default => 'npm run dev',
        };

        if ($language !== 'php') {
            return Blade::render(
                (string) file_get_contents(resource_path("stubs/build-application-{$language}.sh")),
                [
                    'name' => $name,
                    'javascript' => $packageManager,
                    'installCmd' => $packageInstall,
                    'buildCmd' => $packageBuild,
                    'devCmd' => $packageDev,
                ],
            );
        }

        $with = implode(',', $servicesArray);

        $servicesString = $servicesArray === ['none']
            ? 'none'
            : implode(' ', $servicesArray);

        $devcontainerFlag = $devcontainer ? '--devcontainer' : '';

        $frontendFlag = ($frontend && $frontend !== 'none' && $frontend !== 'custom')
            ? "--{$frontend}"
            : null;

        if ($frontendFlag === '--livewire' && $livewireClassComponents) {
            $frontendFlag = '--livewire --livewire-class-components';
        }

        $authFlag = $auth && $auth !== 'laravel' ? "--{$auth}" : null;

        $testFramework = $testing ? "--{$testing}" : null;

        $usingFlag = $using ? "--using=\"{$using}\"" : null;

        $teamsFlag = $teams ? '--teams' : null;

        $boostFlag = $boost ? '--boost' : '--no-boost';

        $noNodeFlag = ($noNode || $frontend !== 'custom') ? '--no-node' : null;

        $databaseFlag = $database !== 'none' ? "--database={$database}" : null;

        $options = implode(' ', array_filter([
            $frontendFlag,
            $authFlag,
            $testFramework,
            $usingFlag,
            $teamsFlag,
            $boostFlag,
            $noNodeFlag,
            $databaseFlag,
        ]));

        return Blade::render(
            (string) file_get_contents(resource_path('stubs/build-application-php.sh')),
            [
                'name' => $name,
                'options' => $options,
                'with' => $with,
                'php' => $php,
                'services' => $servicesString,
                'devcontainer' => $devcontainerFlag,
                'isCustomStarterKit' => $frontend === 'custom',
                'installCmd' => 'sail '.$packageInstall,
                'devCmd' => 'sail '.$packageDev,
            ],
        );
    }
}
