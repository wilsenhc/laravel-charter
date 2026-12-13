<?php

declare(strict_types=1);

use App\Models\GlossaryTerm;
use Database\Seeders\GlossaryTermSeeder;

it('prunes glossary terms removed from the JSON file', function () {
    GlossaryTerm::create([
        'slug' => 'removed-term',
        'category' => 'Concept',
        'builder_params' => [],
        'related' => [],
        'translations' => [],
    ]);

    $this->seed(GlossaryTermSeeder::class);

    expect(GlossaryTerm::where('slug', 'removed-term')->exists())->toBeFalse()
        ->and(GlossaryTerm::where('slug', 'lerd')->exists())->toBeTrue();
});
