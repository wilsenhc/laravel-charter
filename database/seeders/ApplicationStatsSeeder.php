<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Environment;
use App\Models\ApplicationService;
use App\Models\ApplicationStat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class ApplicationStatsSeeder extends Seeder
{
    public function run(): void
    {
        $serviceNames = Environment::allServiceNames();

        foreach ($serviceNames as $name) {
            ApplicationService::firstOrCreate(['name' => $name]);
        }

        $services = ApplicationService::whereIn('name', $serviceNames)->pluck('id', 'name');

        $records = [];

        for ($i = 0; $i < 300; $i++) {
            $language = $this->weighted(['php', 'rust', 'go'], [85, 8, 7]);
            $isPhp = $language === 'php';
            $phpVersion = $this->weighted(['8.5', '8.4', '8.3'], [50, 35, 15]);
            $starterKit = $this->weighted(
                ['react', 'vue', 'livewire', 'svelte', 'none', 'custom'],
                [25, 20, 20, 15, 15, 5],
            );
            $javascriptRuntime = $this->weighted(
                ['bun', 'npm', 'pnpm', 'yarn'],
                [35, 30, 20, 15],
            );
            $authProvider = $this->weighted(
                ['laravel', 'no-authentication', 'workos'],
                [50, 30, 20],
            );
            $testingFramework = $this->weighted(['pest', 'phpunit'], [70, 30]);
            $teams = $this->randomBool(35);
            $boost = $this->randomBool(60);
            $devcontainer = $this->randomBool(30);
            $noNode = $this->randomBool(20);
            $livewireClassComponents = $starterKit === 'livewire' && $this->randomBool(40);
            $customStarterKit = $starterKit === 'custom';

            $mcpSource = $this->randomBool(30) ? $this->weighted(
                ['claude', 'cursor', 'codex', 'opencode', 'webmcp'],
                [30, 25, 20, 15, 10],
            ) : 'web';

            $databaseDriver = $this->weighted(
                ['mysql', 'postgres', 'mariadb', 'postgres-pgvector', 'postgres-timescaledb', 'sqlite', 'none'],
                [28, 35, 10, 5, 5, 12, 5],
            );

            $daysAgo = fake()->numberBetween(0, 180);
            $createdAt = now()->subDays($daysAgo)->subHours(fake()->numberBetween(0, 23));

            $records[] = [
                'environment' => $this->weighted(['lerd', 'sail'], [60, 40]),
                'language' => $language,
                'php_version' => $isPhp ? $phpVersion : null,
                'starter_kit' => $isPhp ? $starterKit : null,
                'custom_starter_kit' => $isPhp && $customStarterKit,
                'javascript_runtime' => $isPhp && $customStarterKit ? null : $javascriptRuntime,
                'auth_provider' => $isPhp && $starterKit !== 'none' ? $authProvider : null,
                'testing_framework' => $isPhp ? $testingFramework : null,
                'teams' => $isPhp && $teams,
                'boost' => $isPhp && $boost,
                'devcontainer' => $isPhp && $devcontainer,
                'no_node' => $isPhp && $noNode,
                'livewire_class_components' => $isPhp && $livewireClassComponents,
                'database_driver' => $databaseDriver === 'none' ? null : $databaseDriver,
                'mcp_source' => $mcpSource,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        ApplicationStat::insert($records);

        $stats = ApplicationStat::all();

        foreach ($stats as $stat) {
            $selectedServices = $this->pickServices($services);

            if ($selectedServices !== []) {
                $stat->services()->sync($selectedServices);
            }
        }
    }

    /**
     * @param  array<string>  $options
     * @param  array<int>  $weights
     */
    private function weighted(array $options, array $weights): string
    {
        $total = array_sum($weights);
        $random = fake()->numberBetween(0, $total);
        $cumulative = 0;

        foreach (array_combine($options, $weights) as $option => $weight) {
            $cumulative += $weight;
            if ($random <= $cumulative) {
                return $option;
            }
        }

        return $options[0];
    }

    private function randomBool(int $truePercentage): bool
    {
        return fake()->numberBetween(1, 100) <= $truePercentage;
    }

    /**
     * @param  Collection<string, int>  $services
     * @return array<int>
     */
    private function pickServices(Collection $services): array
    {
        $selected = [];

        foreach ($services as $name => $id) {
            $popularity = match ($name) {
                'redis', 'mailpit' => 80,
                'meilisearch', 'typesense' => 25,
                'valkey', 'mongo' => 20,
                'clickhouse' => 5,
                'spamassassin' => 5,
                'mosparo' => 3,
                'umami' => 5,
                'adminer', 'phpmyadmin', 'pgadmin', 'redisinsight' => 10,
                'mongo-express', 'elasticvue', 'kafka-ui', 'opensearch-dashboards', 'typesense-dashboard' => 5,
                default => 10,
            };

            if ($this->randomBool($popularity)) {
                $selected[] = $name;
            }
        }

        return $services->only($selected)->values()->all();
    }
}
