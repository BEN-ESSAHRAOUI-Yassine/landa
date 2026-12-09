<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('the application shell renders the french navigation', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('lang="fr"', false)
        ->assertSee('dir="ltr"', false)
        ->assertSee('Tableau de bord - Landa', false)
        ->assertSee(__('navigation.dashboard'))
        ->assertSee(__('navigation.properties'))
        ->assertSee(__('navigation.backup'));
});

test('the shell switches to right-to-left for arabic', function () {
    app()->setLocale('ar');

    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertSee('dir="rtl"', false);
});

test('the navigation exposes every required module', function () {
    $labels = collect(config('navigation.groups'))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label');

    expect($labels)->toHaveCount(15)
        ->toContain('navigation.properties')
        ->toContain('navigation.tenants')
        ->toContain('navigation.contracts')
        ->toContain('navigation.rent')
        ->toContain('navigation.electricity')
        ->toContain('navigation.water')
        ->toContain('navigation.utility_bills')
        ->toContain('navigation.expenses')
        ->toContain('navigation.expense_categories')
        ->toContain('navigation.documents')
        ->toContain('navigation.reports')
        ->toContain('navigation.exports')
        ->toContain('navigation.settings')
        ->toContain('navigation.backup');
});

test('every navigation item points to a registered route', function () {
    $routes = collect(config('navigation.groups'))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('route');

    expect($routes)->not->toBeEmpty();
    expect(route('dashboard'))->toContain('/dashboard');

    foreach ($routes as $route) {
        expect(Route::has($route))->toBeTrue();
    }
});
