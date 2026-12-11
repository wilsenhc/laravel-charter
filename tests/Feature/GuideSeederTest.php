<?php

declare(strict_types=1);

use App\Models\Guide;
use Database\Seeders\GuideSeeder;

test('every seeded guide has complete translations', function () {
    $this->seed(GuideSeeder::class);

    $guides = Guide::all();

    expect($guides)->not->toBeEmpty();

    foreach ($guides as $guide) {
        expect($guide->hasFullTranslation('en'))->toBeTrue("{$guide->slug} is missing en translations")
            ->and($guide->hasFullTranslation('es'))->toBeTrue("{$guide->slug} is missing es translations");
    }
});

test('seeds a sail twin for every lerd guide', function () {
    $this->seed(GuideSeeder::class);

    $slugs = Guide::pluck('slug');

    $lerd = $slugs->filter(fn (string $slug): bool => str_starts_with($slug, 'laravel-lerd-'));
    $sail = $slugs->filter(fn (string $slug): bool => str_starts_with($slug, 'laravel-sail-'));

    expect($sail)->toHaveCount($lerd->count());
});
