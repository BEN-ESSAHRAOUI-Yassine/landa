<?php

use Illuminate\Support\Facades\Route;

test('password reset routes do not exist', function () {
    expect(Route::has('password.request'))->toBeFalse()
        ->and(Route::has('password.reset'))->toBeFalse()
        ->and(Route::has('password.email'))->toBeFalse()
        ->and(Route::has('password.update'))->toBeFalse();
});

test('the forgot password screen is not accessible', function () {
    $this->get('/forgot-password')->assertNotFound();
});

test('a password reset cannot be requested', function () {
    $this->post('/forgot-password', ['email' => 'owner@example.test'])->assertNotFound();
});

test('a password reset screen is not accessible', function () {
    $this->get('/reset-password/any-token')->assertNotFound();
});
