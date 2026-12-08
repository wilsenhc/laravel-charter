<?php

declare(strict_types=1);

use App\Models\ApplicationService;
use App\Models\ApplicationStat;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

describe('index', function () {
    test('renders the stats page with empty state', function () {
        get(route('stats.index', ['locale' => 'en']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Stats/Index')
                    ->where('total', 0)
                    ->has('languages')
                    ->has('phpVersions')
                    ->has('services')
                    ->has('starterKits')
                    ->has('javascriptRuntimes')
                    ->has('authProviders')
                    ->has('testingFrameworks')
                    ->has('booleanOptions')
                    ->has('filters'),
            );
    });

    test('shows aggregated stats from stored builds', function () {
        ApplicationStat::factory()->count(3)->create([
            'php_version' => '8.5',
            'starter_kit' => 'react',
        ]);

        ApplicationStat::factory()->count(2)->create([
            'php_version' => '8.4',
            'starter_kit' => 'vue',
        ]);

        get(route('stats.index', ['locale' => 'en']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Stats/Index')
                    ->where('total', 5)
                    ->where('languages', ['php' => 5])
                    ->where('phpVersions', ['8.5' => 3, '8.4' => 2])
                    ->where('starterKits', ['react' => 3, 'vue' => 2]),
            );
    });

    test('separates languages from php-only statistics', function () {
        ApplicationStat::factory()->count(2)->create();

        ApplicationStat::factory()->create([
            'language' => 'rust',
            'php_version' => null,
            'starter_kit' => null,
            'testing_framework' => null,
            'auth_provider' => null,
        ]);

        get(route('stats.index', ['locale' => 'en']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Stats/Index')
                    ->where('total', 3)
                    ->where('languages', ['php' => 2, 'rust' => 1])
                    ->where('phpVersions', ['8.5' => 2])
                    ->where('starterKits', ['react' => 2]),
            );
    });

    test('filters by date range', function () {
        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(10),
        ]);

        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(5),
        ]);

        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(1),
        ]);

        $from = now()->subDays(7)->format('Y-m-d');

        get(route('stats.index', ['locale' => 'en', 'from' => $from]))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Stats/Index')
                    ->where('total', 2)
                    ->where('filters.from', $from),
            );
    });

    test('filters by to date', function () {
        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(10),
        ]);

        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(5),
        ]);

        $to = now()->subDays(7)->format('Y-m-d');

        get(route('stats.index', ['locale' => 'en', 'to' => $to]))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Stats/Index')
                    ->where('total', 1),
            );
    });

    test('filters by both from and to', function () {
        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(20),
        ]);

        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(12),
        ]);

        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(8),
        ]);

        ApplicationStat::factory()->create([
            'created_at' => now()->subDays(2),
        ]);

        $from = now()->subDays(15)->format('Y-m-d');
        $to = now()->subDays(6)->format('Y-m-d');

        get(route('stats.index', ['locale' => 'en', 'from' => $from, 'to' => $to]))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Stats/Index')
                    ->where('total', 2),
            );
    });

    test('aggregates services correctly', function () {
        $redis = ApplicationService::where('name', 'redis')->first();
        $postgres = ApplicationService::where('name', 'postgres')->first();

        $stat1 = ApplicationStat::factory()->create();
        $stat1->services()->sync([$redis->id, $postgres->id]);

        $stat2 = ApplicationStat::factory()->create();
        $stat2->services()->sync([$redis->id]);

        $stat3 = ApplicationStat::factory()->create();
        $stat3->services()->sync([$postgres->id, $redis->id]);

        get(route('stats.index', ['locale' => 'en']))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Stats/Index')
                    ->where('total', 3)
                    ->has('services', function (Assert $services) {
                        $services->where('redis', 3)
                            ->where('postgres', 2);
                    }),
            );
    });
});
