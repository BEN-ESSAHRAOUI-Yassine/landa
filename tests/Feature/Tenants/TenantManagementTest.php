<?php

use App\Enums\ContractStatus;
use App\Livewire\Tenants\Form;
use App\Livewire\Tenants\Index;
use App\Livewire\Tenants\Show;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('an owner can create a tenant', function () {
    Livewire::test(Form::class)
        ->set('full_name', 'Yassine El Amrani')
        ->set('phone', '+212661234567')
        ->set('email', 'yassine@example.com')
        ->set('national_id', 'AB123456')
        ->call('save')
        ->assertHasNoErrors();

    $tenant = Tenant::firstOrFail();

    expect($tenant->full_name)->toBe('Yassine El Amrani')
        ->and($tenant->phone)->toBe('+212661234567')
        ->and($tenant->email)->toBe('yassine@example.com');
});

test('a tenant requires a name and a phone number', function () {
    Livewire::test(Form::class)
        ->set('full_name', '')
        ->set('phone', '')
        ->call('save')
        ->assertHasErrors(['full_name', 'phone']);

    expect(Tenant::count())->toBe(0);
});

test('a tenant email must be valid when provided', function () {
    Livewire::test(Form::class)
        ->set('full_name', 'Salma Benali')
        ->set('phone', '+212662345678')
        ->set('email', 'not-an-email')
        ->call('save')
        ->assertHasErrors('email');
});

test('a tenant can be edited', function () {
    $tenant = Tenant::factory()->create();

    Livewire::test(Form::class, ['tenant' => $tenant])
        ->assertSet('full_name', $tenant->full_name)
        ->set('full_name', 'Nom corrigé')
        ->call('save')
        ->assertHasNoErrors();

    expect($tenant->fresh()->full_name)->toBe('Nom corrigé');
});

test('a tenant without an active contract can be archived and restored', function () {
    $tenant = Tenant::factory()->create();

    Livewire::test(Show::class, ['tenant' => $tenant])
        ->call('archive');

    expect($tenant->fresh()->isArchived())->toBeTrue();

    Livewire::test(Show::class, ['tenant' => $tenant])
        ->call('restore');

    expect($tenant->fresh()->isArchived())->toBeFalse();
});

test('a tenant with an active contract cannot be archived', function () {
    $tenant = Tenant::factory()->create();

    RentalContract::factory()
        ->for(Unit::factory())
        ->for($tenant)
        ->create(['status' => ContractStatus::Active]);

    Livewire::test(Show::class, ['tenant' => $tenant])
        ->call('archive');

    expect($tenant->fresh()->isArchived())->toBeFalse();
});

test('the tenant list can be searched by name or phone', function () {
    Tenant::factory()->create(['full_name' => 'Yassine El Amrani', 'phone' => '+212661234567']);
    Tenant::factory()->create(['full_name' => 'Salma Benali', 'phone' => '+212662345678']);

    Livewire::test(Index::class)
        ->set('search', 'Yassine')
        ->assertSee('Yassine El Amrani')
        ->assertDontSee('Salma Benali');

    Livewire::test(Index::class)
        ->set('search', '662345678')
        ->assertSee('Salma Benali')
        ->assertDontSee('Yassine El Amrani');
});

test('the tenant detail page lists their contracts', function () {
    $tenant = Tenant::factory()->create();
    $contract = RentalContract::factory()->for($tenant)->create();

    Livewire::test(Show::class, ['tenant' => $tenant])
        ->assertSee($contract->unit->name)
        ->assertSee($contract->unit->property->name);
});
