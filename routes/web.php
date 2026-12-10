<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Http\Controllers\BuildApplicationController;
use App\Http\Controllers\BuildPackageController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\GlossaryController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\McpController;
use App\Http\Controllers\StaticPageController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

/**
 * Slugs that changed when the content moved from Laravel Sail to Lerd.
 */
$legacySlugs = [
    'glossary' => [
        'laravel-sail' => 'lerd',
        'mongodb' => 'mongo',
        'pgsql' => 'postgres',
    ],
    'guides' => [
        'laravel-sail-with-livewire' => 'laravel-lerd-with-livewire',
        'laravel-sail-with-mailpit' => 'laravel-lerd-with-mailpit',
        'laravel-sail-with-meilisearch' => 'laravel-lerd-with-meilisearch',
        'laravel-sail-with-mysql' => 'laravel-lerd-with-mysql',
        'laravel-sail-with-postgresql' => 'laravel-lerd-with-postgresql',
        'laravel-sail-with-react' => 'laravel-lerd-with-react',
        'laravel-sail-with-redis' => 'laravel-lerd-with-redis',
        'laravel-sail-with-vue' => 'laravel-lerd-with-vue',
    ],
    'compare' => [
        'mysql-vs-pgsql' => 'mysql-vs-postgres',
    ],
];

foreach ($legacySlugs as $section => $redirects) {
    foreach ($redirects as $from => $to) {
        Route::redirect("/{$section}/{$from}", "/{$section}/{$to}", 301);

        foreach (Locale::codes() as $locale) {
            Route::redirect("/{$locale}/{$section}/{$from}", "/{$locale}/{$section}/{$to}", 301);
        }
    }
}

Route::prefix('{locale}')
    ->whereIn('locale', Locale::codes())
    ->group(function () {
        Route::get('/application', [BuildApplicationController::class, 'index'])->name('build.application.index');
        Route::get('/package', [BuildPackageController::class, 'index'])->name('build.package.index');
        Route::get('/stats', [StatsController::class, 'index'])->name('stats.index');
        Route::get('/privacy', [StaticPageController::class, 'privacy'])->name('privacy');
        Route::get('/terms', [StaticPageController::class, 'terms'])->name('terms');
        Route::get('/glossary', [GlossaryController::class, 'index'])->name('glossary.index');
        Route::get('/glossary/{term}', [GlossaryController::class, 'show'])->name('glossary.show');
        Route::get('/compare/{comparison}', [ComparisonController::class, 'show'])->name('comparison.show');
        Route::get('/mcp', [McpController::class, 'index'])->name('mcp.index');
        Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
        Route::get('/guides/{guide}', [GuideController::class, 'show'])->name('guides.show');
    });

Route::get('/', [HomepageController::class, 'index']);
Route::get('/{locale}', [HomepageController::class, 'index'])->where('locale', implode('|', Locale::codes()));
Route::get('/application', [BuildApplicationController::class, 'index']);
Route::get('/application/build', [BuildApplicationController::class, 'show'])->name('build.application.show');
Route::get('/package', [BuildPackageController::class, 'index']);
Route::get('/package/build', [BuildPackageController::class, 'show'])->name('build.package.show');
Route::get('/stats', [StatsController::class, 'index']);
Route::get('/privacy', [StaticPageController::class, 'privacy']);
Route::get('/terms', [StaticPageController::class, 'terms']);
Route::get('/glossary', [GlossaryController::class, 'index']);
Route::get('/glossary/{term}', [GlossaryController::class, 'show']);
Route::get('/compare/{comparison}', [ComparisonController::class, 'show']);
Route::get('/mcp', [McpController::class, 'index']);
Route::get('/guides', [GuideController::class, 'index']);
Route::get('/guides/{guide}', [GuideController::class, 'show']);

Route::get('/sitemap.xml', [StaticPageController::class, 'sitemap'])->name('sitemap');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
