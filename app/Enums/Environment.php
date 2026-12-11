<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A local development environment Charter can generate a setup script for.
 * Each environment declares the options its tooling supports; the builder,
 * validation and script generation all read capabilities from here.
 */
enum Environment: string
{
    case LERD = 'lerd';
    case SAIL = 'sail';

    public function label(): string
    {
        return match ($this) {
            self::LERD => 'Lerd',
            self::SAIL => 'Sail',
        };
    }

    /**
     * Short capability hint shown under the environment name in the builder.
     */
    public function summary(): string
    {
        return match ($this) {
            self::LERD => 'Podman · .lerd.yaml',
            self::SAIL => 'Docker · compose.yaml',
        };
    }

    /**
     * @return list<string>
     */
    public function languages(): array
    {
        return match ($this) {
            self::LERD => ['php', 'rust', 'go'],
            self::SAIL => ['php', 'rust', 'go'],
        };
    }

    /**
     * @return list<string>
     */
    public function phpVersions(): array
    {
        return match ($this) {
            self::LERD => ['8.5', '8.4', '8.3'],
            self::SAIL => ['8.5', '8.4', '8.3'],
        };
    }

    /**
     * @return list<string>
     */
    public function databaseDrivers(): array
    {
        return match ($this) {
            self::LERD => [
                'mysql',
                'mariadb',
                'postgres',
                'postgres-pgvector',
                'postgres-timescaledb',
                'sqlite',
            ],
            self::SAIL => [
                'mysql',
                'mariadb',
                'postgres',
                'sqlite',
                'sqlsrv',
            ],
        };
    }

    /**
     * Non-database services this environment supports.
     *
     * @return list<string>
     */
    public function serviceNames(): array
    {
        return Service::values($this);
    }

    /**
     * Every service name accepted in the services[] input, including database
     * families and the "none" sentinel.
     *
     * @return list<string>
     */
    public function acceptedServiceNames(): array
    {
        $names = [...$this->serviceNames(), ...$this->databaseDrivers(), 'none'];

        foreach (Service::cases() as $service) {
            if (in_array($service->value, $names, true) || $service->supports($this)) {
                $names = [...$names, ...$service->aliases()];
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Stub file for a language, relative to resources/stubs.
     */
    public function stub(string $language): string
    {
        return match ($this) {
            self::LERD => "lerd/build-application-{$language}.sh",
            self::SAIL => "sail/build-application-{$language}.sh",
        };
    }

    public static function default(): self
    {
        return self::LERD;
    }

    /**
     * Every language any environment supports, for MCP schemas.
     *
     * @return list<string>
     */
    public static function allLanguages(): array
    {
        return self::mergeOptions(fn (self $environment): array => $environment->languages());
    }

    /**
     * @return list<string>
     */
    public static function allPhpVersions(): array
    {
        return self::mergeOptions(fn (self $environment): array => $environment->phpVersions());
    }

    /**
     * @return list<string>
     */
    public static function allDatabaseDrivers(): array
    {
        return self::mergeOptions(fn (self $environment): array => $environment->databaseDrivers());
    }

    /**
     * @return list<string>
     */
    public static function allServiceNames(): array
    {
        return self::mergeOptions(fn (self $environment): array => $environment->serviceNames());
    }

    /**
     * @return list<string>
     */
    public static function allAcceptedServiceNames(): array
    {
        return array_values(array_unique([...self::allServiceNames(), ...self::allDatabaseDrivers(), 'none']));
    }

    /**
     * @param  callable(self): array<string>  $options
     * @return list<string>
     */
    private static function mergeOptions(callable $options): array
    {
        $merged = [];

        foreach (self::cases() as $environment) {
            $merged = [...$merged, ...$options($environment)];
        }

        return array_values(array_unique($merged));
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $environment): string => $environment->value, self::cases());
    }
}
