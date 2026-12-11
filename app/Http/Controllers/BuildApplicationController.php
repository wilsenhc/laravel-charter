<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\BuildApplicationScriptAction;
use App\Enums\BuildOptions;
use App\Http\Requests\BuildShowRequest;
use App\Jobs\RecordApplicationBuildStatJob;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;

class BuildApplicationController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $locale = app()->getLocale();

        Head::title(__('build.application.title'))
            ->description(__('build.application.meta_description'))
            ->canonical('/'.$locale.'/application');

        Head::schema(Schema::breadcrumbs()->items([
            __('meta.app_name') => url($locale),
            __('build.application.title') => url($locale.'/application'),
        ]));

        return Inertia::render('Build/Application', [
            'url' => config('app.url'),
            'presets' => (object) BuildOptions::applicationPreset($request->query()),
        ]);
    }

    public function show(BuildShowRequest $request, BuildApplicationScriptAction $buildScript): Response
    {
        $validated = $request->validated();
        $language = $validated['language'];
        $isPhp = $language === 'php';

        $data = [
            'name' => $validated['name'],
            'environment' => $validated['environment'],
            'language' => $language,
            'javascript' => $validated['javascript'] ?? null,
            'services' => $validated['services'],
            'database' => $validated['database'] ?? 'none',
        ];

        if ($isPhp) {
            $data += [
                'frontend' => $validated['frontend'] ?? 'none',
                'auth' => $validated['auth'] ?? 'laravel',
                'testing' => $validated['testing'] ?? 'pest',
                'php' => $validated['php'] ?? '8.5',
                'using' => $validated['using'] ?? null,
                'teams' => $validated['teams'] ?? false,
                'livewire-class-components' => $validated['livewire-class-components'] ?? false,
                'boost' => $request->has('boost'),
                'devcontainer' => $validated['devcontainer'] ?? false,
            ];
        }

        $script = $buildScript($data);

        if (! Str::contains($request->userAgent() ?? '', 'Mozilla')) {
            $statData = $isPhp
                ? [
                    'environment' => $validated['environment'],
                    'language' => $language,
                    'php_version' => $data['php'],
                    'starter_kit' => $data['frontend'],
                    'custom_starter_kit' => $data['frontend'] === 'custom',
                    'javascript_runtime' => $data['javascript'],
                    'auth_provider' => $data['auth'],
                    'testing_framework' => $data['testing'],
                    'teams' => $data['teams'],
                    'boost' => $data['boost'],
                    'devcontainer' => $data['devcontainer'],
                    'no_node' => false,
                    'livewire_class_components' => $data['livewire-class-components'],
                    'database_driver' => $data['database'] !== 'none' ? $data['database'] : null,
                    'mcp_source' => 'web',
                ]
                : [
                    'environment' => $validated['environment'],
                    'language' => $language,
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
                    'database_driver' => $data['database'] !== 'none' ? $data['database'] : null,
                    'mcp_source' => 'web',
                ];

            RecordApplicationBuildStatJob::dispatch(
                data: $statData,
                services: $data['services'],
            );
        }

        return response($script, 200, [
            'Content-Type' => 'text/plain',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
