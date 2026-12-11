<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $services = [
        'postgres',
        'mongo',
        'clickhouse',
        'dragonfly',
        'elasticsearch',
        'opensearch',
        'solr',
        'spamassassin',
        'mercure',
        'kafka',
        'beanstalkd',
        'stripe-mock',
        'localstack',
        'floci',
        'smocker',
        'gotenberg',
        'mosparo',
        'umami',
        'adminer',
        'phpmyadmin',
        'pgadmin',
        'redisinsight',
        'mongo-express',
        'elasticvue',
        'kafka-ui',
        'opensearch-dashboards',
        'typesense-dashboard',
        'postgres-pgvector',
        'postgres-timescaledb',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('application_services')) {
            return;
        }

        foreach ($this->services as $name) {
            DB::table('application_services')->updateOrInsert(
                ['name' => $name],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('application_services')) {
            return;
        }

        DB::table('application_services')->whereIn('name', $this->services)->delete();
    }
};
