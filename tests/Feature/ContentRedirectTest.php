<?php

declare(strict_types=1);

use function Pest\Laravel\get;

it('redirects legacy sail-era slugs', function (string $from, string $to) {
    get($from)->assertStatus(301)->assertRedirect($to);
})->with([
    ['/glossary/laravel-sail', '/glossary/lerd'],
    ['/en/glossary/pgsql', '/en/glossary/postgres'],
    ['/es/glossary/mongodb', '/es/glossary/mongo'],
    ['/guides/laravel-sail-with-postgresql', '/guides/laravel-lerd-with-postgresql'],
    ['/en/guides/laravel-sail-with-vue', '/en/guides/laravel-lerd-with-vue'],
    ['/compare/mysql-vs-pgsql', '/compare/mysql-vs-postgres'],
]);
