<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\BuildOptions;
use App\Enums\Locale;
use App\Models\Comparison;
use App\Models\GlossaryTerm;
use App\Models\Guide;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Head\Enums\ImageType;
use Laravel\Head\Enums\OgType;
use Laravel\Head\Enums\TwitterCard;
use Laravel\Head\Facades\Head;
use Laravel\Head\HeadBuilder;
use SchaeferSoft\LaravelLlmsTxt\Entry;
use SchaeferSoft\LaravelLlmsTxt\LlmsTxt;
use SchaeferSoft\LaravelLlmsTxt\Section;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[\Override]
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureLlmsTxt();
        $this->configureHead();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Define the /llms.txt document served to LLM agents.
     */
    protected function configureLlmsTxt(): void
    {
        LlmsTxt::configure(function (LlmsTxt $llms): void {
            $locale = Locale::default()->value;

            $llms
                ->title('Charter for Laravel')
                ->description('Charter simplifies creating new Laravel apps in PHP, Rust, or Go, and Laravel packages: pick your options visually, then copy a single CLI command that scaffolds your project.')
                ->section('Build', function (Section $section) use ($locale): void {
                    $section
                        ->entry('Application builder', route('build.application.index', ['locale' => $locale]), 'Visually configure a new PHP, Rust, or Go Laravel application and get a one-line install command.')
                        ->entry('Package builder', route('build.package.index', ['locale' => $locale]), 'Visually configure a new Laravel package and get a one-line install command.')
                        ->entry('Build statistics', route('stats.index', ['locale' => $locale]), 'Aggregate statistics of the apps and packages scaffolded through Charter.');
                })
                ->section('Guides', function (Section $section) use ($locale): void {
                    $section
                        ->entry('Guides index', route('guides.index', ['locale' => $locale]), 'Step-by-step configuration guides for Laravel Sail services, starter kits, and packages.')
                        ->entries(
                            Guide::all()->filter(fn (Guide $guide): bool => $guide->hasFullTranslation($locale)),
                            fn (Guide $guide): Entry => Entry::create(
                                $guide->translations[$locale]['heading'],
                                route('guides.show', ['locale' => $locale, 'guide' => $guide->slug]),
                                $guide->translations[$locale]['meta_description'],
                            ));
                })
                ->section('Glossary', function (Section $section) use ($locale): void {
                    $section
                        ->entry('Glossary index', route('glossary.index', ['locale' => $locale]), 'Laravel Sail and ecosystem terms grouped by category.')
                        ->entries(GlossaryTerm::all(), fn (GlossaryTerm $term): Entry => Entry::create(
                            $term->translations[$locale]['title'],
                            route('glossary.show', ['locale' => $locale, 'term' => $term->slug]),
                            $term->translations[$locale]['summary'],
                        ));
                })
                ->section('Comparisons', function (Section $section) use ($locale): void {
                    $section
                        ->entries(Comparison::all(), fn (Comparison $comparison): Entry => Entry::create(
                            $comparison->translations[$locale]['page_title'],
                            route('comparison.show', ['locale' => $locale, 'comparison' => $comparison->slug]),
                            $comparison->translations[$locale]['meta_description'],
                        ));
                })
                ->section('For AI agents', function (Section $section) use ($locale): void {
                    $section
                        ->entry('Charter MCP server', route('mcp.index', ['locale' => $locale]), sprintf('MCP endpoint at %s exposing the build-application and build-package tools, which return the same bash scripts with full parameter validation. Client setup examples for Claude, Cursor, Codex, and opencode.', url('/mcp/charter')))
                        ->entry('Application build endpoint', route('build.application.show'), $this->applicationBuildEndpointDescription())
                        ->entry('Package build endpoint', route('build.package.show'), $this->packageBuildEndpointDescription());
                })
                ->section('Optional', function (Section $section) use ($locale): void {
                    $section
                        ->entry('Privacy policy', route('privacy', ['locale' => $locale]))
                        ->entry('Terms of service', route('terms', ['locale' => $locale]));
                });
        });
    }

    /**
     * Enumerate the application build endpoint parameters from BuildOptions
     * so the list cannot drift from the validation rules.
     */
    protected function applicationBuildEndpointDescription(): string
    {
        return sprintf(
            "Returns a text/plain bash script. Example: curl -fsSL '%s' | bash. Parameters: name (required, alpha_dash); language (%s, default php); services[] (%s, PHP only); frontend (%s, PHP only, default none); auth (%s, PHP only, default laravel); testing (%s, PHP only, default pest); php (%s, PHP only, default 8.5); database (%s, PHP only, default none); javascript (%s); using (PHP only, URL of a custom starter kit); boolean flags: teams, no-node, livewire-class-components, boost, devcontainer (PHP only).",
            route('build.application.show', ['name' => 'blog', 'services' => ['mysql', 'redis']]),
            implode(', ', BuildOptions::AVAILABLE_LANGUAGES->values()),
            implode(', ', BuildOptions::AVAILABLE_SERVICES->values()),
            implode(', ', BuildOptions::AVAILABLE_STARTER_KITS->values()),
            implode(', ', BuildOptions::AVAILABLE_AUTH_PROVIDERS->values()),
            implode(', ', BuildOptions::AVAILABLE_TESTING_FRAMEWORKS->values()),
            implode(', ', BuildOptions::AVAILABLE_PHP_VERSIONS->values()),
            implode(', ', BuildOptions::AVAILABLE_DATABASE_DRIVERS->values()),
            implode(', ', BuildOptions::AVAILABLE_JAVASCRIPT_RUNTIMES->values()),
        );
    }

    /**
     * Enumerate the package build endpoint parameters from BuildOptions so
     * the list cannot drift from the validation rules.
     */
    protected function packageBuildEndpointDescription(): string
    {
        return sprintf(
            "Returns a text/plain bash script. Example: curl -fsSL '%s' | bash. Parameters: name (required, alpha_dash); features (comma-separated: %s); php (%s, default 8.5); package_name (vendor/package format); package_name_human; package_description; author_name; author_email; vendor_namespace (alpha_dash); class_name (alpha_dash).",
            route('build.package.show', ['name' => 'blog-package', 'features' => 'config,routes']),
            implode(', ', BuildOptions::AVAILABLE_PACKAGE_FEATURES->values()),
            implode(', ', BuildOptions::AVAILABLE_PHP_VERSIONS->values()),
        );
    }

    /**
     * Configure Laravel Head metadata defaults, globals, and error pages.
     */
    protected function configureHead(): void
    {
        Head::defaults(fn (HeadBuilder $head) => $head
            ->title(__('meta.app_name'), suffix: ' — '.__('meta.app_name'))
            ->description(__('meta.description'))
            ->canonical()
            ->og(
                type: OgType::Website,
                title: __('meta.og_title'),
                description: __('meta.og_description'),
                image: url('/social-preview.png'),
                siteName: __('meta.app_name'),
            )
            ->twitter(
                card: TwitterCard::SummaryWithLargeImage,
                title: __('meta.twitter_title'),
                description: __('meta.twitter_description'),
            )
            ->searchableByRobots()
        );

        Head::inertiaGlobals(fn (HeadBuilder $head) => $head
            ->viewport('width=device-width, initial-scale=1, viewport-fit=cover')
            ->themeColor('#171717')
            ->colorScheme('light dark')
            ->favicon('/favicon.svg', type: ImageType::Svg)
            ->appleTouchIcon('/apple-touch-icon-180x180.png', sizes: '180x180')
            ->manifest('/manifest.webmanifest')
            ->webAppCapable()
            ->appleWebAppStatusBarStyle('black-translucent')
        );

        Head::errors(fn ($errors) => $errors
            ->defaults(robots: 'noindex, follow')
            ->status(404, title: 'Page Not Found', description: 'The page you are looking for could not be found.')
        );
    }
}
