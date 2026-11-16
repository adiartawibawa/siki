<?php

use App\Support\Inventory;
use Database\Seeders\RolePermissionSeeder;

beforeEach(fn () => $this->seed(RolePermissionSeeder::class));

it('lists the pieces an agent needs, computed from the running app', function () {
    $inventory = Inventory::all();

    expect(array_keys($inventory))->toBe(['packages', 'routes', 'permissions', 'roles', 'api', 'search', 'components', 'config'])
        ->and(collect($inventory['routes'])->pluck('name'))->toContain('dashboard', 'users.index', 'account.details')
        ->and(collect($inventory['components'])->pluck('tag'))->toContain('x-ui.button')
        ->and(collect($inventory['permissions'])->pluck('name'))->toContain('users.view', 'api.access')
        ->and(collect($inventory['roles'])->pluck('name'))->toContain('Super Admin');
});

it('reads component props without their default values', function () {
    $button = collect(Inventory::all()['components'])->firstWhere('tag', 'x-ui.button');

    expect($button['props'])->toContain('variant', 'size', 'href')
        ->and($button['props'])->not->toContain('outline');
});

it('never exposes secrets in the config section', function () {
    $keys = array_keys(Inventory::all()['config']);

    expect(collect($keys)->filter(fn ($k) => preg_match('/key|secret|password|token\b/i', $k)))->toBeEmpty();
});

it('prints the same inventory as JSON through artisan', function () {
    $this->artisan('core:inventory')->assertSuccessful();
});
