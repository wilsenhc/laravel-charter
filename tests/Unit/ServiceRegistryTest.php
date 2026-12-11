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

test('legacy aliases resolve to their canonical service', function () {
    expect(Service::fromInput('pgsql'))->toBe(Service::POSTGRES)
        ->and(Service::fromInput('mongo'))->toBe(Service::MONGODB)
        ->and(Service::fromInput('minio'))->toBe(Service::RUSTFS)
        ->and(Service::fromInput('oracle'))->toBeNull();
});

test('lerd maps canonical names to its native service names', function () {
    expect(Service::POSTGRES->native(Environment::LERD))->toBe('postgres')
        ->and(Service::MONGODB->native(Environment::LERD))->toBe('mongo')
        ->and(Service::SQLITE->native(Environment::LERD))->toBeNull()
        ->and(Service::REDIS->supports(Environment::LERD))->toBeTrue();
});

test('the lerd environment accepts canonical names and aliases', function () {
    $accepted = Environment::LERD->acceptedServiceNames();

    expect($accepted)
        ->toContain('postgres', 'pgsql', 'mongodb', 'mongo', 'redis', 'none');
});

test('the lerd environment groups non-database services', function () {
    $groups = Service::groups(Environment::LERD);

    expect($groups['databases'])->toContain('mongodb', 'clickhouse')
        ->and($groups['cache'])->toContain('redis')
        ->and($groups['admin'])->toContain('phpmyadmin')
        ->and($groups)->not->toHaveKey('missing');
});
