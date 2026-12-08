<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the owner account can be created from the console', function () {
    $this->artisan('app:create-owner', [
        '--name' => 'Youssef El Idrissi',
        '--email' => 'Owner@Example.Test',
        '--password' => 'correct-horse-battery-42',
    ])->assertSuccessful();

    $owner = User::query()->sole();

    expect($owner->name)->toBe('Youssef El Idrissi')
        ->and($owner->email)->toBe('owner@example.test')
        ->and($owner->email_verified_at)->not->toBeNull()
        ->and(Hash::check('correct-horse-battery-42', $owner->password))->toBeTrue();
});

test('the command refuses to create a second owner without force', function () {
    User::factory()->create(['email' => 'first@example.test']);

    $this->artisan('app:create-owner', [
        '--name' => 'Second Owner',
        '--email' => 'second@example.test',
        '--password' => 'correct-horse-battery-42',
    ])->assertFailed();

    expect(User::query()->count())->toBe(1);
});

test('force updates the existing owner account', function () {
    $owner = User::factory()->create(['email' => 'first@example.test']);

    $this->artisan('app:create-owner', [
        '--name' => 'Updated Owner',
        '--email' => 'updated@example.test',
        '--password' => 'another-strong-pass-42',
        '--force' => true,
    ])->assertSuccessful();

    $owner->refresh();

    expect($owner->name)->toBe('Updated Owner')
        ->and($owner->email)->toBe('updated@example.test')
        ->and(Hash::check('another-strong-pass-42', $owner->password))->toBeTrue();
});

test('weak passwords are rejected', function () {
    $this->artisan('app:create-owner', [
        '--name' => 'Owner',
        '--email' => 'owner@example.test',
        '--password' => 'short',
    ])->assertFailed();

    expect(User::query()->count())->toBe(0);
});
