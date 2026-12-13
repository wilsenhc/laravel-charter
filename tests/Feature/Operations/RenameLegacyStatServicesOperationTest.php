<?php

declare(strict_types=1);

use App\Models\ApplicationService;
use App\Models\ApplicationStat;

use function Pest\Laravel\artisan;

test('renames legacy services and moves their stats', function () {
    $old = ApplicationService::firstOrCreate(['name' => 'pgsql']);

    $stat = ApplicationStat::create([
        'language' => 'php',
        'php_version' => '8.5',
        'starter_kit' => 'none',
        'testing_framework' => 'pest',
        'database_driver' => 'pgsql',
    ]);

    $stat->services()->sync([$old->id]);

    $operation = basename(
        collect(glob(base_path('operations/*_rename_legacy_stat_services.php')))->firstOrFail(),
        '.php',
    );

    artisan('operations:run', ['operation' => $operation])->assertSuccessful();

    expect(ApplicationService::where('name', 'pgsql')->exists())->toBeFalse()
        ->and(ApplicationService::whereIn('name', ['mongodb', 'minio', 'mailtrap-local'])->exists())->toBeFalse()
        ->and($stat->fresh()->database_driver)->toBe('postgres')
        ->and($stat->fresh()->services->pluck('name')->all())->toBe(['postgres'])
        ->and(ApplicationService::where('name', 'postgres')->exists())->toBeTrue();
});
