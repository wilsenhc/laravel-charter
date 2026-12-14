<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Http\Controllers\BuildApplicationController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\GlossaryController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\McpController;
use App\Http\Controllers\StaticPageController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

/**
 * Slugs that changed when the content moved from Laravel Sail to Lerd.
 * Guide slugs are NOT redirected: the Sail twins live at the original
 * laravel-sail-with-* slugs.
 */
$legacySlugs = [
    'glossary' => [
        'laravel-sail' => 'sail',
        'mongodb' => 'mongo',
        'pgsql' => 'postgres',
    ],
    'compare' => [
        'mysql-vs-pgsql' => 'mysql-vs-postgres',
    ],
];

foreach ($legacySlugs as $section => $redirects) {
    foreach ($redirects as $from => $to) {
        Route::permanentRedirect("/{$section}/{$from}", "/{$section}/{$to}");

        foreach (Locale::codes() as $locale) {
            Route::permanentRedirect("/{$locale}/{$section}/{$from}", "/{$locale}/{$section}/{$to}");
        }
    }
}

// Legacy package URLs point at the application builder instead of 404.
Route::permanentRedirect('/package', '/application');
Route::permanentRedirect('/package/build', '/application');

foreach (Locale::codes() as $locale) {
    Route::permanentRedirect("/{$locale}/package", "/{$locale}/application");
}

Route::prefix('{locale}')
    ->whereIn('locale', Locale::codes())
    ->group(function () {
        Route::get('/application', [BuildApplicationController::class, 'index'])->name('build.application.index');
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

Route::get('/', [BuildApplicationController::class, 'index']);
Route::get('/{locale}', [BuildApplicationController::class, 'index'])->where('locale', implode('|', Locale::codes()));
Route::get('/application', [BuildApplicationController::class, 'index']);
Route::get('/application/build', [BuildApplicationController::class, 'show'])->name('build.application.show');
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
