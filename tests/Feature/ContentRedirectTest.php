<?php

declare(strict_types=1);

use function Pest\Laravel\get;

it('redirects legacy sail-era slugs', function (string $from, string $to) {
    get($from)->assertStatus(301)->assertRedirect($to);
})->with([
    ['/glossary/laravel-sail', '/glossary/sail'],
    ['/en/glossary/pgsql', '/en/glossary/postgres'],
    ['/es/glossary/mongodb', '/es/glossary/mongo'],
    ['/compare/mysql-vs-pgsql', '/compare/mysql-vs-postgres'],
]);

it('does not redirect sail guide slugs away from their twins', function (string $path) {
    expect(get($path)->status())->not->toBe(301);
})->with([
    '/guides/laravel-sail-with-postgresql',
    '/en/guides/laravel-sail-with-vue',
]);

it('redirects legacy package URLs', function (string $from, string $to) {
    get($from)->assertStatus(301)->assertRedirect($to);
})->with([
    ['/package', '/application'],
    ['/package/build', '/application'],
    ['/en/package', '/en/application'],
    ['/es/package', '/es/application'],
]);
