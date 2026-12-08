<?php

declare(strict_types=1);

namespace App\Enums;

enum BuildOptions
{
    case AVAILABLE_LANGUAGES;
    case AVAILABLE_SERVICES;
    case AVAILABLE_STARTER_KITS;
    case AVAILABLE_JAVASCRIPT_RUNTIMES;
    case AVAILABLE_AUTH_PROVIDERS;
    case AVAILABLE_TESTING_FRAMEWORKS;
    case AVAILABLE_PHP_VERSIONS;
    case AVAILABLE_DATABASE_DRIVERS;
    case AVAILABLE_PACKAGE_FEATURES;

    /**
     * Lerd services the application builder exposes. Database families handled
     * by the Database select (mysql, mariadb, postgres) are not repeated here;
     * mongo is the exception because Laravel has no standard MongoDB driver.
     *
     * @var list<string>
     */
    private const array SERVICE_NAMES = [
        'mongo',
        'clickhouse',
        'redis',
        'valkey',
        'dragonfly',
        'memcached',
        'meilisearch',
        'typesense',
        'elasticsearch',
        'opensearch',
        'solr',
        'rustfs',
        'mailpit',
        'spamassassin',
        'rabbitmq',
        'soketi',
        'mercure',
        'kafka',
        'beanstalkd',
        'selenium',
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
    ];

    /**
     * Legacy Sail service names accepted from old links and mapped to Lerd.
     *
     * @var array<string, string>
     */
    public const array LEGACY_SERVICE_ALIASES = [
        'pgsql' => 'postgres',
        'mongodb' => 'mongo',
        'mailtrap-local' => 'mailpit',
    ];

    /**
     * @var list<string>
     */
    public const array DATABASE_SERVICES = [
        'mysql',
        'mariadb',
        'postgres',
        'postgres-pgvector',
        'postgres-timescaledb',
        'sqlite',
    ];

    /**
     * @var array<string, string>
     */
    private const array SERVICE_LABELS = [
        'mongo' => 'MongoDB',
        'clickhouse' => 'ClickHouse',
        'redis' => 'Redis',
        'valkey' => 'Valkey',
        'dragonfly' => 'Dragonfly',
        'memcached' => 'Memcached',
        'meilisearch' => 'Meilisearch',
        'typesense' => 'Typesense',
        'elasticsearch' => 'Elasticsearch',
        'opensearch' => 'OpenSearch',
        'solr' => 'Solr',
        'rustfs' => 'RustFS',
        'mailpit' => 'Mailpit',
        'spamassassin' => 'SpamAssassin',
        'rabbitmq' => 'RabbitMQ',
        'soketi' => 'Soketi',
        'mercure' => 'Mercure',
        'kafka' => 'Kafka',
        'beanstalkd' => 'Beanstalkd',
        'selenium' => 'Selenium',
        'stripe-mock' => 'Stripe Mock',
        'localstack' => 'LocalStack',
        'floci' => 'Floci',
        'smocker' => 'Smocker',
        'gotenberg' => 'Gotenberg',
        'mosparo' => 'mosparo',
        'umami' => 'Umami',
        'adminer' => 'Adminer',
        'phpmyadmin' => 'phpMyAdmin',
        'pgadmin' => 'pgAdmin',
        'redisinsight' => 'RedisInsight',
        'mongo-express' => 'Mongo Express',
        'elasticvue' => 'Elasticvue',
        'kafka-ui' => 'Kafka UI',
        'opensearch-dashboards' => 'OpenSearch Dashboards',
        'typesense-dashboard' => 'Typesense Dashboard',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const array SERVICE_GROUPS = [
        'databases' => ['mongo', 'clickhouse'],
        'cache' => ['redis', 'valkey', 'dragonfly', 'memcached'],
        'search' => ['meilisearch', 'typesense', 'elasticsearch', 'opensearch', 'solr'],
        'storage' => ['rustfs'],
        'mail' => ['mailpit', 'spamassassin'],
        'messaging' => ['rabbitmq', 'soketi', 'mercure', 'kafka', 'beanstalkd'],
        'testing' => ['selenium', 'stripe-mock', 'localstack', 'floci', 'smocker'],
        'admin' => [
            'adminer',
            'phpmyadmin',
            'pgadmin',
            'redisinsight',
            'mongo-express',
            'elasticvue',
            'kafka-ui',
            'opensearch-dashboards',
            'typesense-dashboard',
        ],
        'other' => ['gotenberg', 'mosparo', 'umami'],
    ];

    /**
     * @var array<string, string>
     */
    private const array DATABASE_LABELS = [
        'mysql' => 'MySQL',
        'mariadb' => 'MariaDB',
        'postgres' => 'PostgreSQL',
        'postgres-pgvector' => 'PostgreSQL + pgvector',
        'postgres-timescaledb' => 'PostgreSQL + TimescaleDB',
        'sqlite' => 'SQLite',
    ];

    /**
     * @return array<string>
     */
    public function values(): array
    {
        return match ($this) {
            self::AVAILABLE_LANGUAGES => ['php', 'rust', 'go'],
            self::AVAILABLE_SERVICES => self::SERVICE_NAMES,
            self::AVAILABLE_STARTER_KITS => [
                'none',
                'livewire',
                'vue',
                'react',
                'svelte',
                'custom',
            ],
            self::AVAILABLE_JAVASCRIPT_RUNTIMES => ['npm', 'pnpm', 'bun', 'yarn'],
            self::AVAILABLE_AUTH_PROVIDERS => ['no-authentication', 'laravel', 'workos'],
            self::AVAILABLE_TESTING_FRAMEWORKS => ['pest', 'phpunit'],
            self::AVAILABLE_PHP_VERSIONS => ['8.5', '8.4', '8.3'],
            self::AVAILABLE_DATABASE_DRIVERS => ['mysql', 'mariadb', 'postgres', 'postgres-pgvector', 'postgres-timescaledb', 'sqlite'],
            self::AVAILABLE_PACKAGE_FEATURES => [
                'config',
                'routes',
                'views',
                'translations',
                'migrations',
                'assets',
                'commands',
                'facade',
                'boost-skill',
            ],
        };
    }

    /**
     * @return array<string, string> Display labels keyed by value for values that need one.
     */
    public function labels(): array
    {
        return match ($this) {
            self::AVAILABLE_SERVICES => self::SERVICE_LABELS,
            self::AVAILABLE_DATABASE_DRIVERS => self::DATABASE_LABELS,
            default => [],
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::AVAILABLE_LANGUAGES => 'availableLanguages',
            self::AVAILABLE_SERVICES => 'availableServices',
            self::AVAILABLE_STARTER_KITS => 'availableStarterKits',
            self::AVAILABLE_JAVASCRIPT_RUNTIMES => 'availableJavascriptRuntimes',
            self::AVAILABLE_AUTH_PROVIDERS => 'availableAuthProviders',
            self::AVAILABLE_TESTING_FRAMEWORKS => 'availableTestingFrameworks',
            self::AVAILABLE_PHP_VERSIONS => 'availablePhpVersions',
            self::AVAILABLE_DATABASE_DRIVERS => 'availableDatabaseDrivers',
            self::AVAILABLE_PACKAGE_FEATURES => 'availablePackageFeatures',
        };
    }

    /**
     * Every service name the API accepts, including legacy aliases and the
     * database families the Database select owns.
     *
     * @return list<string>
     */
    public static function acceptedServiceNames(): array
    {
        return array_values(array_unique([
            ...self::SERVICE_NAMES,
            ...self::DATABASE_SERVICES,
            ...array_keys(self::LEGACY_SERVICE_ALIASES),
            'none',
        ]));
    }

    public static function normalizeService(string $service): ?string
    {
        $service = self::LEGACY_SERVICE_ALIASES[$service] ?? $service;

        if ($service === 'none' || in_array($service, self::SERVICE_NAMES, true) || self::isDatabaseService($service)) {
            return $service;
        }

        return null;
    }

    public static function isDatabaseService(string $service): bool
    {
        return in_array($service, self::DATABASE_SERVICES, true);
    }

    public static function normalizeDatabase(string $database): string
    {
        return $database === 'pgsql' ? 'postgres' : $database;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function serviceGroups(): array
    {
        return self::SERVICE_GROUPS;
    }

    /**
     * @return array<string, string>
     */
    public static function databaseLabels(): array
    {
        return self::DATABASE_LABELS;
    }

    /**
     * Extract a valid application-builder preset from arbitrary input (query
     * parameters, curated guide data), dropping unknown or unsupported values.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function applicationPreset(array $input): array
    {
        $preset = [];

        if (is_string($input['name'] ?? null) && preg_match('/^[a-zA-Z0-9_-]+$/', $input['name'])) {
            $preset['name'] = $input['name'];
        }

        if (is_string($input['language'] ?? null) && in_array($input['language'], self::AVAILABLE_LANGUAGES->values(), true)) {
            $preset['language'] = $input['language'];
        }

        $services = self::listValues($input['services'] ?? null, self::acceptedServiceNames());
        $normalized = [];

        foreach ($services as $service) {
            $name = self::normalizeService($service);

            if ($name !== null && ! in_array($name, $normalized, true)) {
                $normalized[] = $name;
            }
        }

        if ($normalized !== [] && (! in_array('none', $normalized, true) || count($normalized) <= 1)) {
            $preset['services'] = $normalized;
        }

        foreach ([
            'frontend' => self::AVAILABLE_STARTER_KITS,
            'auth' => self::AVAILABLE_AUTH_PROVIDERS,
            'testing' => self::AVAILABLE_TESTING_FRAMEWORKS,
            'javascript' => self::AVAILABLE_JAVASCRIPT_RUNTIMES,
            'php' => self::AVAILABLE_PHP_VERSIONS,
        ] as $key => $case) {
            if (is_string($input[$key] ?? null) && in_array($input[$key], $case->values(), true)) {
                $preset[$key] = $input[$key];
            }
        }

        if (is_string($input['database'] ?? null)) {
            $database = self::normalizeDatabase($input['database']);

            if (in_array($database, [...self::AVAILABLE_DATABASE_DRIVERS->values(), 'none'], true)) {
                $preset['database'] = $database;
            }
        }

        if (is_string($input['using'] ?? null)
            && filter_var($input['using'], FILTER_VALIDATE_URL) !== false
            && ($input['frontend'] ?? null) === 'custom') {
            $preset['using'] = $input['using'];
        }

        foreach (['teams', 'boost', 'livewire-class-components'] as $flag) {
            if (isset($input[$flag])) {
                $preset[$flag] = true;
            }
        }

        if (($preset['language'] ?? 'php') !== 'php') {
            return array_intersect_key($preset, array_flip(['name', 'language', 'javascript', 'services', 'database']));
        }

        return $preset;
    }

    /**
     * Extract a valid package-builder preset from arbitrary input.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function packagePreset(array $input): array
    {
        $preset = [];

        if (is_string($input['name'] ?? null) && preg_match('/^[a-zA-Z0-9_-]+$/', $input['name'])) {
            $preset['name'] = $input['name'];
        }

        if (is_string($input['php'] ?? null) && in_array($input['php'], self::AVAILABLE_PHP_VERSIONS->values(), true)) {
            $preset['php'] = $input['php'];
        }

        $features = self::listValues($input['features'] ?? null, self::AVAILABLE_PACKAGE_FEATURES->values());

        if ($features !== []) {
            $preset['features'] = $features;
        }

        return $preset;
    }

    /**
     * @param  array<string>  $allowed
     * @return array<string>
     */
    private static function listValues(mixed $value, array $allowed): array
    {
        $items = is_array($value)
            ? $value
            : (is_string($value) ? explode(',', $value) : []);

        return array_values(array_intersect(
            array_filter($items, is_string(...)),
            $allowed,
        ));
    }
}
