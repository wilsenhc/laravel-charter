<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ApplicationStat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;

class StatsController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $locale = app()->getLocale();

        Head::title(__('stats.title'))
            ->description(__('stats.meta_description'))
            ->canonical('/'.$locale.'/stats');

        Head::schema(Schema::breadcrumbs()->items([
            __('meta.app_name') => url($locale),
            __('stats.title') => url($locale.'/stats'),
        ]));
        $appQuery = ApplicationStat::query();

        $from = $request->query('from', now()->subDays(30)->format('Y-m-d'));
        $to = $request->query('to', now()->format('Y-m-d'));

        $appQuery->whereDate('application_stats.created_at', '>=', $from);

        if ($to) {
            $appQuery->whereDate('application_stats.created_at', '<=', $to);
        }

        // App stats...
        $languages = (clone $appQuery)
            ->selectRaw('language, count(*) as count')
            ->groupBy('language')
            ->orderByDesc('count')
            ->pluck('count', 'language');

        $environments = (clone $appQuery)
            ->selectRaw('environment, count(*) as count')
            ->groupBy('environment')
            ->orderByDesc('count')
            ->pluck('count', 'environment');

        $phpVersions = (clone $appQuery)
            ->where('language', 'php')
            ->selectRaw('php_version, count(*) as count')
            ->groupBy('php_version')
            ->orderByDesc('count')
            ->pluck('count', 'php_version');

        $services = (clone $appQuery)
            ->join('application_stat_services', 'application_stats.id', '=', 'application_stat_services.stat_id')
            ->join('application_services', 'application_stat_services.service_id', '=', 'application_services.id')
            ->selectRaw('application_services.name, count(*) as count')
            ->groupBy('application_services.name')
            ->orderByDesc('count')
            ->pluck('count', 'name');

        $starterKits = (clone $appQuery)
            ->where('language', 'php')
            ->selectRaw('starter_kit, count(*) as count')
            ->groupBy('starter_kit')
            ->orderByDesc('count')
            ->pluck('count', 'starter_kit');

        $javascriptRuntimes = (clone $appQuery)
            ->whereNotNull('javascript_runtime')
            ->selectRaw('javascript_runtime, count(*) as count')
            ->groupBy('javascript_runtime')
            ->orderByDesc('count')
            ->pluck('count', 'javascript_runtime');

        $authProviders = (clone $appQuery)
            ->where('language', 'php')
            ->whereNotNull('auth_provider')
            ->selectRaw('auth_provider, count(*) as count')
            ->groupBy('auth_provider')
            ->orderByDesc('count')
            ->pluck('count', 'auth_provider');

        $testingFrameworks = (clone $appQuery)
            ->where('language', 'php')
            ->selectRaw('testing_framework, count(*) as count')
            ->groupBy('testing_framework')
            ->orderByDesc('count')
            ->pluck('count', 'testing_framework');

        $databaseDrivers = (clone $appQuery)
            ->whereNotNull('database_driver')
            ->selectRaw('database_driver, count(*) as count')
            ->groupBy('database_driver')
            ->orderByDesc('count')
            ->pluck('count', 'database_driver');

        $booleanOptions = (clone $appQuery)->where('language', 'php')->toBase()->select(
            DB::raw('SUM(CASE WHEN teams THEN 1 ELSE 0 END) as teams'),
            DB::raw('SUM(CASE WHEN boost THEN 1 ELSE 0 END) as boost'),
            DB::raw('SUM(CASE WHEN devcontainer THEN 1 ELSE 0 END) as devcontainer'),
            DB::raw('SUM(CASE WHEN no_node THEN 1 ELSE 0 END) as no_node'),
            DB::raw('SUM(CASE WHEN livewire_class_components THEN 1 ELSE 0 END) as livewire_class_components'),
            DB::raw('SUM(CASE WHEN custom_starter_kit THEN 1 ELSE 0 END) as custom_starter_kit'),
        )->first();

        $totalApps = $appQuery->count();

        $appMcpSources = (clone $appQuery)
            ->where('mcp_source', '!=', 'web')
            ->selectRaw('mcp_source, count(*) as count')
            ->groupBy('mcp_source')
            ->orderByDesc('count')
            ->pluck('count', 'mcp_source');

        // Package stats were removed with the package builder; the table and
        // its historical rows are kept in the database.

        return Inertia::render('Stats/Index', [
            'languages' => $languages,
            'environments' => $environments,
            'phpVersions' => $phpVersions,
            'services' => $services,
            'starterKits' => $starterKits,
            'javascriptRuntimes' => $javascriptRuntimes,
            'authProviders' => $authProviders,
            'testingFrameworks' => $testingFrameworks,
            'databaseDrivers' => $databaseDrivers,
            'booleanOptions' => $booleanOptions,
            'totalApps' => $totalApps,
            'appMcpSources' => $appMcpSources,
            'total' => $totalApps,
            'filters' => ['from' => $from, 'to' => $to],
        ]);
    }
}
