<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Options shared by every environment. Values that depend on the local
 * development environment live on the Environment and Service enums.
 */
enum BuildOptions
{
    case AVAILABLE_STARTER_KITS;
    case AVAILABLE_JAVASCRIPT_RUNTIMES;
    case AVAILABLE_AUTH_PROVIDERS;
    case AVAILABLE_TESTING_FRAMEWORKS;

    /**
     * @return array<string>
     */
    public function values(): array
    {
        return match ($this) {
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
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::AVAILABLE_STARTER_KITS => 'availableStarterKits',
            self::AVAILABLE_JAVASCRIPT_RUNTIMES => 'availableJavascriptRuntimes',
            self::AVAILABLE_AUTH_PROVIDERS => 'availableAuthProviders',
            self::AVAILABLE_TESTING_FRAMEWORKS => 'availableTestingFrameworks',
        };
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
        $environment = is_string($input['environment'] ?? null)
            ? (Environment::tryFrom($input['environment']) ?? Environment::default())
            : Environment::default();

        $preset = [];

        if (is_string($input['name'] ?? null) && preg_match('/^[a-zA-Z0-9_-]+$/', $input['name'])) {
            $preset['name'] = $input['name'];
        }

        if (is_string($input['environment'] ?? null) && in_array($input['environment'], Environment::values(), true)) {
            $preset['environment'] = $input['environment'];
        }

        if (is_string($input['language'] ?? null) && in_array($input['language'], $environment->languages(), true)) {
            $preset['language'] = $input['language'];
        }

        $services = self::listValues($input['services'] ?? null, $environment->acceptedServiceNames());
        $normalized = [];

        foreach ($services as $service) {
            $name = Service::fromInput($service)?->value;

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
        ] as $key => $case) {
            if (is_string($input[$key] ?? null) && in_array($input[$key], $case->values(), true)) {
                $preset[$key] = $input[$key];
            }
        }

        if (is_string($input['php'] ?? null) && in_array($input['php'], $environment->phpVersions(), true)) {
            $preset['php'] = $input['php'];
        }

        if (is_string($input['database'] ?? null)) {
            if (in_array($input['database'], [...$environment->databaseDrivers(), 'none'], true)) {
                $preset['database'] = $input['database'];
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
            return array_intersect_key($preset, array_flip(['name', 'environment', 'language', 'javascript', 'services', 'database']));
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
