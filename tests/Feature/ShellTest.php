<?php

use App\Models\User;

test('the application shell renders the french navigation', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('lang="fr"', false)
        ->assertSee('dir="ltr"', false)
        ->assertSee('Tableau de bord - Landa', false)
        ->assertSee(__('navigation.dashboard'))
        ->assertSee(__('navigation.properties'))
        ->assertSee(__('navigation.soon'));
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

test('navigation items without a route are rendered as disabled entries', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'))->assertOk();

    expect(config('navigation.groups'))->not->toBeEmpty();
    expect(route('dashboard'))->toContain('/dashboard');

    $response->assertSee('disabled', false);
});
