<?php

declare(strict_types=1);

use App\Models\ApplicationService;
use App\Models\ApplicationStat;

use function Pest\Laravel\artisan;

test('renames mongo to mongodb and moves its stats', function () {
    $old = ApplicationService::firstOrCreate(['name' => 'mongo']);

    $stat = ApplicationStat::create([
        'language' => 'php',
        'php_version' => '8.5',
        'starter_kit' => 'none',
        'testing_framework' => 'pest',
    ]);

    $stat->services()->sync([$old->id]);

    $operation = basename(
        collect(glob(base_path('operations/*_rename_stat_services_to_canonical.php')))->firstOrFail(),
        '.php',
    );

    artisan('operations:run', ['operation' => $operation])->assertSuccessful();

    expect(ApplicationService::where('name', 'mongo')->exists())->toBeFalse()
        ->and(ApplicationService::where('name', 'mongodb')->exists())->toBeTrue()
        ->and($stat->fresh()->services->pluck('name')->all())->toBe(['mongodb']);
});
