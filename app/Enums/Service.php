<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Canonical service registry. Canonical names are environment-neutral; each
 * environment maps them to the native name its tooling expects.
 */
enum Service: string
{
    // Database drivers (owned by the Database select).
    case MYSQL = 'mysql';
    case MARIADB = 'mariadb';
    case POSTGRES = 'postgres';
    case POSTGRES_PGVECTOR = 'postgres-pgvector';
    case POSTGRES_TIMESCALEDB = 'postgres-timescaledb';
    case SQLITE = 'sqlite';

    // Services (owned by the Services checkboxes).
    case MONGODB = 'mongodb';
    case CLICKHOUSE = 'clickhouse';
    case REDIS = 'redis';
    case VALKEY = 'valkey';
    case DRAGONFLY = 'dragonfly';
    case MEMCACHED = 'memcached';
    case MEILISEARCH = 'meilisearch';
    case TYPESENSE = 'typesense';
    case ELASTICSEARCH = 'elasticsearch';
    case OPENSEARCH = 'opensearch';
    case SOLR = 'solr';
    case RUSTFS = 'rustfs';
    case MAILPIT = 'mailpit';
    case SPAMASSASSIN = 'spamassassin';
    case RABBITMQ = 'rabbitmq';
    case SOKETI = 'soketi';
    case MERCURE = 'mercure';
    case KAFKA = 'kafka';
    case BEANSTALKD = 'beanstalkd';
    case SELENIUM = 'selenium';
    case STRIPE_MOCK = 'stripe-mock';
    case LOCALSTACK = 'localstack';
    case FLOCI = 'floci';
    case SMOCKER = 'smocker';
    case GOTENBERG = 'gotenberg';
    case MOSPARO = 'mosparo';
    case UMAMI = 'umami';
    case ADMINER = 'adminer';
    case PHPMYADMIN = 'phpmyadmin';
    case PGADMIN = 'pgadmin';
    case REDISINSIGHT = 'redisinsight';
    case MONGO_EXPRESS = 'mongo-express';
    case ELASTICVUE = 'elasticvue';
    case KAFKA_UI = 'kafka-ui';
    case OPENSEARCH_DASHBOARDS = 'opensearch-dashboards';
    case TYPESENSE_DASHBOARD = 'typesense-dashboard';
    case MAILTRAP_LOCAL = 'mailtrap-local';
    case SQLSRV = 'sqlsrv';

    /**
     * Order the builder UI lists service groups in.
     *
     * @var list<string>
     */
    public const array GROUP_ORDER = [
        'databases',
        'cache',
        'search',
        'storage',
        'mail',
        'messaging',
        'testing',
        'admin',
        'other',
    ];

    /**
     * @var array<string, array{label: string, group: string, database?: true, aliases?: list<string>, native?: array<string, string>}>
     */
    private const array META = [
        'mysql' => ['label' => 'MySQL', 'group' => 'databases', 'database' => true, 'native' => ['lerd' => 'mysql', 'sail' => 'mysql']],
        'mariadb' => ['label' => 'MariaDB', 'group' => 'databases', 'database' => true, 'native' => ['lerd' => 'mariadb', 'sail' => 'mariadb']],
        'postgres' => ['label' => 'PostgreSQL', 'group' => 'databases', 'database' => true, 'aliases' => ['pgsql'], 'native' => ['lerd' => 'postgres', 'sail' => 'pgsql']],
        'postgres-pgvector' => ['label' => 'PostgreSQL + pgvector', 'group' => 'databases', 'database' => true, 'native' => ['lerd' => 'postgres-pgvector']],
        'postgres-timescaledb' => ['label' => 'PostgreSQL + TimescaleDB', 'group' => 'databases', 'database' => true, 'native' => ['lerd' => 'postgres-timescaledb']],
        'sqlite' => ['label' => 'SQLite', 'group' => 'databases', 'database' => true],
        'mongodb' => ['label' => 'MongoDB', 'group' => 'databases', 'aliases' => ['mongo'], 'native' => ['lerd' => 'mongo', 'sail' => 'mongodb']],
        'clickhouse' => ['label' => 'ClickHouse', 'group' => 'databases', 'native' => ['lerd' => 'clickhouse']],
        'redis' => ['label' => 'Redis', 'group' => 'cache', 'native' => ['lerd' => 'redis', 'sail' => 'redis']],
        'valkey' => ['label' => 'Valkey', 'group' => 'cache', 'native' => ['lerd' => 'valkey', 'sail' => 'valkey']],
        'dragonfly' => ['label' => 'Dragonfly', 'group' => 'cache', 'native' => ['lerd' => 'dragonfly']],
        'memcached' => ['label' => 'Memcached', 'group' => 'cache', 'native' => ['lerd' => 'memcached', 'sail' => 'memcached']],
        'meilisearch' => ['label' => 'Meilisearch', 'group' => 'search', 'native' => ['lerd' => 'meilisearch', 'sail' => 'meilisearch']],
        'typesense' => ['label' => 'Typesense', 'group' => 'search', 'native' => ['lerd' => 'typesense', 'sail' => 'typesense']],
        'elasticsearch' => ['label' => 'Elasticsearch', 'group' => 'search', 'native' => ['lerd' => 'elasticsearch']],
        'opensearch' => ['label' => 'OpenSearch', 'group' => 'search', 'native' => ['lerd' => 'opensearch']],
        'solr' => ['label' => 'Solr', 'group' => 'search', 'native' => ['lerd' => 'solr']],
        'rustfs' => ['label' => 'RustFS', 'group' => 'storage', 'aliases' => ['minio'], 'native' => ['lerd' => 'rustfs', 'sail' => 'rustfs']],
        'mailpit' => ['label' => 'Mailpit', 'group' => 'mail', 'native' => ['lerd' => 'mailpit', 'sail' => 'mailpit']],
        'spamassassin' => ['label' => 'SpamAssassin', 'group' => 'mail', 'native' => ['lerd' => 'spamassassin']],
        'rabbitmq' => ['label' => 'RabbitMQ', 'group' => 'messaging', 'native' => ['lerd' => 'rabbitmq', 'sail' => 'rabbitmq']],
        'soketi' => ['label' => 'Soketi', 'group' => 'messaging', 'native' => ['lerd' => 'soketi', 'sail' => 'soketi']],
        'mercure' => ['label' => 'Mercure', 'group' => 'messaging', 'native' => ['lerd' => 'mercure']],
        'kafka' => ['label' => 'Kafka', 'group' => 'messaging', 'native' => ['lerd' => 'kafka']],
        'beanstalkd' => ['label' => 'Beanstalkd', 'group' => 'messaging', 'native' => ['lerd' => 'beanstalkd']],
        'selenium' => ['label' => 'Selenium', 'group' => 'testing', 'native' => ['lerd' => 'selenium', 'sail' => 'selenium']],
        'stripe-mock' => ['label' => 'Stripe Mock', 'group' => 'testing', 'native' => ['lerd' => 'stripe-mock']],
        'localstack' => ['label' => 'LocalStack', 'group' => 'testing', 'native' => ['lerd' => 'localstack']],
        'floci' => ['label' => 'Floci', 'group' => 'testing', 'native' => ['lerd' => 'floci']],
        'smocker' => ['label' => 'Smocker', 'group' => 'testing', 'native' => ['lerd' => 'smocker']],
        'gotenberg' => ['label' => 'Gotenberg', 'group' => 'other', 'native' => ['lerd' => 'gotenberg']],
        'mosparo' => ['label' => 'mosparo', 'group' => 'other', 'native' => ['lerd' => 'mosparo']],
        'umami' => ['label' => 'Umami', 'group' => 'other', 'native' => ['lerd' => 'umami']],
        'adminer' => ['label' => 'Adminer', 'group' => 'admin', 'native' => ['lerd' => 'adminer']],
        'phpmyadmin' => ['label' => 'phpMyAdmin', 'group' => 'admin', 'native' => ['lerd' => 'phpmyadmin']],
        'pgadmin' => ['label' => 'pgAdmin', 'group' => 'admin', 'native' => ['lerd' => 'pgadmin']],
        'redisinsight' => ['label' => 'RedisInsight', 'group' => 'admin', 'native' => ['lerd' => 'redisinsight']],
        'mongo-express' => ['label' => 'Mongo Express', 'group' => 'admin', 'native' => ['lerd' => 'mongo-express']],
        'elasticvue' => ['label' => 'Elasticvue', 'group' => 'admin', 'native' => ['lerd' => 'elasticvue']],
        'kafka-ui' => ['label' => 'Kafka UI', 'group' => 'admin', 'native' => ['lerd' => 'kafka-ui']],
        'opensearch-dashboards' => ['label' => 'OpenSearch Dashboards', 'group' => 'admin', 'native' => ['lerd' => 'opensearch-dashboards']],
        'typesense-dashboard' => ['label' => 'Typesense Dashboard', 'group' => 'admin', 'native' => ['lerd' => 'typesense-dashboard']],
        'mailtrap-local' => ['label' => 'Mailtrap', 'group' => 'mail', 'native' => ['sail' => 'mailtrap-local']],
        'sqlsrv' => ['label' => 'SQL Server', 'group' => 'databases', 'database' => true],
    ];

    public function label(): string
    {
        return self::META[$this->value]['label'];
    }

    public function group(): string
    {
        return self::META[$this->value]['group'];
    }

    public function isDatabase(): bool
    {
        return self::META[$this->value]['database'] ?? false;
    }

    /**
     * @return list<string>
     */
    public function aliases(): array
    {
        return self::META[$this->value]['aliases'] ?? [];
    }

    /**
     * The name this environment's tooling uses, or null when unsupported.
     */
    public function native(Environment $environment): ?string
    {
        return self::META[$this->value]['native'][$environment->value] ?? null;
    }

    public function supports(Environment $environment): bool
    {
        return $this->native($environment) !== null;
    }

    /**
     * Resolve a canonical name or any accepted alias.
     */
    public static function fromInput(string $input): ?self
    {
        $input = trim($input);

        $case = self::tryFrom($input);

        if ($case instanceof self) {
            return $case;
        }

        foreach (self::cases() as $candidate) {
            if (in_array($input, $candidate->aliases(), true)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Non-database services the environment supports, in builder order.
     *
     * @return list<self>
     */
    public static function forEnvironment(Environment $environment): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $service): bool => ! $service->isDatabase() && $service->supports($environment),
        ));
    }

    /**
     * @return list<string>
     */
    public static function values(Environment $environment): array
    {
        return array_map(fn (self $service): string => $service->value, self::forEnvironment($environment));
    }

    /**
     * @return array<string, string> Canonical name => label, for non-database services.
     */
    public static function labels(): array
    {
        $labels = [];

        foreach (self::cases() as $service) {
            if (! $service->isDatabase()) {
                $labels[$service->value] = $service->label();
            }
        }

        return $labels;
    }

    /**
     * @return array<string, string> Canonical database driver => label.
     */
    public static function databaseLabels(): array
    {
        $labels = [];

        foreach (self::cases() as $service) {
            if ($service->isDatabase()) {
                $labels[$service->value] = $service->label();
            }
        }

        return $labels;
    }

    /**
     * @return array<string, list<string>> Group => non-database canonical names.
     */
    public static function groups(Environment $environment): array
    {
        $groups = [];

        foreach (self::GROUP_ORDER as $group) {
            $services = array_values(array_filter(
                self::forEnvironment($environment),
                fn (self $service): bool => $service->group() === $group,
            ));

            if ($services !== []) {
                $groups[$group] = array_map(fn (self $service): string => $service->value, $services);
            }
        }

        return $groups;
    }
}
