<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

it('serves the application builder at the root', function () {
    get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Build/Application'));
});

it('serves the localized builder at the locale root', function (string $locale) {
    get("/{$locale}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Build/Application')
            ->where('locale', $locale));
})->with(['en', 'es']);
