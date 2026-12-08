<?php

use Illuminate\Support\Facades\Route;

test('email verification routes do not exist', function () {
    expect(Route::has('verification.notice'))->toBeFalse()
        ->and(Route::has('verification.verify'))->toBeFalse()
        ->and(Route::has('verification.send'))->toBeFalse();
});

test('the email verification prompt is not accessible', function () {
    $this->get('/email/verify')->assertNotFound();
});

test('an email verification link is not accessible', function () {
    $this->get('/email/verify/1/any-hash')->assertNotFound();
});
