<?php

use Illuminate\Support\Facades\Route;

test('guests are redirected to login from settings', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});

test('the public registration routes do not exist', function () {
    expect(Route::has('register'))->toBeFalse()
        ->and(Route::has('register.store'))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});

test('the root url redirects to the dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});

test('guests are redirected to login from the core module screens', function () {
    foreach (['properties.index', 'tenants.index', 'contracts.index', 'rent.index', 'rent.generate', 'electricity.index', 'electricity.meters.create', 'water.index', 'water.meters.create', 'utility-bills.index', 'utility-bills.create', 'expenses.index', 'expenses.create', 'expense-categories.index', 'documents.index', 'documents.create', 'reports.index', 'exports.index', 'backups.index'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }
});
