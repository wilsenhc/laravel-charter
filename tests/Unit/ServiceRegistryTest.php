<?php

declare(strict_types=1);

use App\Enums\Environment;
use App\Enums\Service;

test('every service has consistent metadata', function () {
    foreach (Service::cases() as $service) {
        expect($service->label())->not->toBeEmpty()
            ->and(Service::GROUP_ORDER)->toContain($service->group());
    }
});

test('canonical names resolve to themselves', function () {
    foreach (Service::cases() as $service) {
        expect(Service::fromInput($service->value))->toBe($service);
    }
});

test('legacy names are rejected', function () {
    expect(Service::fromInput('pgsql'))->toBeNull()
        ->and(Service::fromInput('mongodb'))->toBeNull()
        ->and(Service::fromInput('mailtrap-local'))->toBeNull()
        ->and(Service::fromInput('minio'))->toBeNull()
        ->and(Service::fromInput('oracle'))->toBeNull();
});

test('lerd maps canonical names to its native service names', function () {
    expect(Service::POSTGRES->native(Environment::LERD))->toBe('postgres')
        ->and(Service::MONGO->native(Environment::LERD))->toBe('mongo')
        ->and(Service::MONGO->native(Environment::SAIL))->toBe('mongodb')
        ->and(Service::SQLITE->native(Environment::LERD))->toBeNull()
        ->and(Service::REDIS->supports(Environment::LERD))->toBeTrue();
});

test('the lerd environment accepts canonical names only', function () {
    $accepted = Environment::LERD->acceptedServiceNames();

    expect($accepted)
        ->toContain('postgres', 'mongo', 'redis', 'none')
        ->not->toContain('pgsql', 'mongodb', 'mailtrap-local', 'minio');
});

test('the lerd environment groups non-database services', function () {
    $groups = Service::groups(Environment::LERD);

    expect($groups['databases'])->toContain('mongo', 'clickhouse')
        ->and($groups['cache'])->toContain('redis')
        ->and($groups['admin'])->toContain('phpmyadmin')
        ->and($groups)->not->toHaveKey('missing');
});
