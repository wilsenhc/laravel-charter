<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\BuildOptions;
use App\Enums\Environment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\ValidationException;

class BuildShowRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    private array $providedParameters = [];

    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->providedParameters = array_keys($this->query->all());

        $environment = $this->query('environment', Environment::default()->value);
        $environment = is_string($environment) ? $environment : Environment::default()->value;
        $environmentOptions = Environment::tryFrom($environment) ?? Environment::default();

        $language = $this->query('language', 'php');
        $language = is_string($language) ? $language : 'php';

        $isPhp = $language === 'php';
        $services = $this->query('services', 'none');
        $services = is_string($services) ? $services : 'none';
        $javascript = $this->query('javascript');
        $database = $this->query('database', 'none');
        $database = is_string($database) ? $database : 'none';

        $normalizedServices = $services === 'none'
            ? ['none']
            : array_values(array_filter(array_map(
                trim(...),
                explode(',', $services),
            ), static fn (string $service): bool => $service !== ''));

        $this->merge([
            'environment' => $environment,
            'language' => $language,
            'services' => $normalizedServices === [] ? ['none'] : $normalizedServices,
            'frontend' => $isPhp ? $this->query('frontend', 'none') : null,
            'auth' => $isPhp ? $this->query('auth', 'laravel') : null,
            'testing' => $isPhp ? $this->query('testing', 'pest') : null,
            'php' => $isPhp ? $this->query('php', $environmentOptions->phpVersions()[0]) : null,
            'teams' => $isPhp && $this->has('teams'),
            'livewire-class-components' => $isPhp && $this->has('livewire-class-components'),
            'devcontainer' => $environmentOptions === Environment::SAIL && $this->has('devcontainer'),
            'database' => $database,
            'javascript' => is_string($javascript) ? $javascript : ($isPhp ? null : 'npm'),
        ]);
    }

    /**
     * @return array<string, list<string|In>|ConditionalRules>
     */
    public function rules(): array
    {
        $environment = Environment::tryFrom((string) $this->input('environment')) ?? Environment::default();

        return [
            'name' => ['required', 'string', 'alpha_dash'],
            'environment' => ['required', 'string', Rule::in(Environment::values())],
            'language' => ['required', 'string', Rule::in($environment->languages())],
            'services' => ['required', 'array'],
            'services.*' => ['string', Rule::in($environment->acceptedServiceNames())],
            'frontend' => ['nullable', 'string', Rule::in(BuildOptions::AVAILABLE_STARTER_KITS->values())],
            'auth' => ['nullable', 'string', Rule::in(BuildOptions::AVAILABLE_AUTH_PROVIDERS->values())],
            'testing' => ['nullable', 'string', Rule::in(BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values())],
            'javascript' => ['nullable', 'string', Rule::in(BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values())],
            'php' => ['nullable', 'string', Rule::in($environment->phpVersions())],
            'using' => Rule::when(
                $this->query('frontend', 'none') === 'custom',
                ['required', 'string', 'url'],
                ['nullable', 'string', 'url'],
            ),
            'teams' => ['boolean'],
            'livewire-class-components' => ['boolean'],
            'devcontainer' => ['boolean'],
            'database' => ['nullable', 'string', Rule::in([...$environment->databaseDrivers(), 'none'])],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $services = $this->array('services');
                $environment = Environment::tryFrom((string) $this->input('environment')) ?? Environment::default();

                if (in_array('none', $services, true) && count($services) > 1) {
                    $validator->errors()->add(
                        'services',
                        'Cannot use "none" with other services.',
                    );
                }

                if ($environment !== Environment::SAIL && in_array('devcontainer', $this->providedParameters, true)) {
                    $validator->errors()->add(
                        'devcontainer',
                        'The devcontainer option is only supported for Sail applications.',
                    );
                }

                if ($this->query('language', 'php') === 'php') {
                    return;
                }

                foreach ([
                    'frontend',
                    'auth',
                    'testing',
                    'php',
                    'using',
                    'teams',
                    'boost',
                    'livewire-class-components',
                ] as $field) {
                    if (in_array($field, $this->providedParameters, true)) {
                        $validator->errors()->add(
                            $field,
                            "The {$field} option is only supported for PHP applications.",
                        );
                    }
                }
            },
        ];
    }

    #[\Override]
    protected function failedValidation(Validator $validator): never
    {
        $errors = $validator->errors()->toArray();
        $hasError = static fn (string $field): bool => collect($errors)
            ->keys()
            ->contains(fn (string $key): bool => $key === $field || str_starts_with($key, "{$field}."));

        $messages = [];
        $isPhp = $this->query('language', 'php') === 'php';
        $environment = Environment::tryFrom((string) $this->input('environment')) ?? Environment::default();

        if ($hasError('name')) {
            $messages[] = 'Invalid application name. Please provide a valid name (alpha_dash characters only).';
        }

        if ($hasError('environment')) {
            $messages[] = 'Invalid environment. Please provide one supported environment ('.implode(', ', Environment::values()).').';
        }

        if ($hasError('language')) {
            $messages[] = 'Invalid language. Please provide one supported language ('.implode(', ', $environment->languages()).').';
        }

        if ($hasError('services')) {
            $messages[] = 'Invalid service name. Please provide one or more of the supported '.$environment->label().' services ('.implode(', ', $environment->serviceNames()).') or "none".';
        }

        if ($isPhp && $hasError('frontend')) {
            $messages[] = 'Invalid starter kit. Please provide one supported starter kit ('.implode(', ', BuildOptions::AVAILABLE_STARTER_KITS->values()).') or leave it empty.';
        }

        if ($isPhp && $hasError('auth')) {
            $messages[] = 'Invalid authentication provider. Please provide one supported provider ('.implode(', ', BuildOptions::AVAILABLE_AUTH_PROVIDERS->values()).') or leave it empty.';
        }

        if ($isPhp && $hasError('testing')) {
            $messages[] = 'Invalid testing framework. Please provide one supported testing framework ('.implode(', ', BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values()).') or leave it empty (it will use pest).';
        }

        if ($hasError('javascript')) {
            $messages[] = 'Invalid JavaScript runtime. Please provide one supported runtime ('.implode(', ', BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values()).') or leave it empty.';
        }

        if ($isPhp && $hasError('php')) {
            $messages[] = 'Invalid PHP version. Please provide one supported version ('.implode(', ', $environment->phpVersions()).').';
        }

        if ($hasError('database')) {
            $requested = (string) $this->query('database', '');
            $messages[] = $requested === 'sqlsrv' && ! in_array('sqlsrv', $environment->databaseDrivers(), true)
                ? 'SQL Server is not a Lerd service. Add an external server with "lerd service external" and select it there.'
                : 'Invalid database driver. Please provide one supported driver ('.implode(', ', $environment->databaseDrivers()).') or "none".';
        }

        if ($isPhp && $hasError('using')) {
            if ($this->query('frontend', 'none') === 'custom') {
                $messages[] = 'Invalid custom starter kit URL. A valid URL is required when using a custom starter kit.';
            } else {
                $messages[] = 'Invalid custom starter kit URL. Please provide a valid URL.';
            }
        }

        if (! $isPhp) {
            foreach ([
                'frontend',
                'auth',
                'testing',
                'php',
                'using',
                'teams',
                'boost',
                'livewire-class-components',
            ] as $field) {
                if ($hasError($field)) {
                    $messages[] = "The {$field} option is only supported for PHP applications.";
                }
            }
        }

        if ($hasError('devcontainer')) {
            $messages[] = 'The devcontainer option is only supported for Sail applications.';
        }

        $name = (string) $this->query('name', '');
        $safeName = preg_match('/^[a-zA-Z0-9_-]+$/', $name) ? $name : '';

        $response = response(
            str_replace(
                ['{{ name }}', '{{ errors }}'],
                [$safeName, $this->formatErrors($messages)],
                (string) file_get_contents(resource_path('stubs/error.sh')),
            ),
            400,
            ['Content-Type' => 'text/plain'],
        );

        throw new ValidationException($validator, $response);
    }

    /**
     * @param  array<string>  $messages
     */
    private function formatErrors(array $messages): string
    {
        return collect($messages)
            ->map(fn (string $message) => 'echo "'.str_replace('"', '\\"', $message).'"')
            ->implode("\n");
    }
}
