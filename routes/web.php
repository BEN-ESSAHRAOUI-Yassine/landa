<?php

use App\Livewire\Contracts;
use App\Livewire\Dashboard;
use App\Livewire\Properties;
use App\Livewire\Rent;
use App\Livewire\Tenants;
use App\Livewire\Units;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');

    Route::livewire('properties', Properties\Index::class)->name('properties.index');
    Route::livewire('properties/create', Properties\Form::class)->name('properties.create');
    Route::livewire('properties/{property}', Properties\Show::class)->name('properties.show');
    Route::livewire('properties/{property}/edit', Properties\Form::class)->name('properties.edit');
    Route::livewire('properties/{property}/units/create', Units\Form::class)->name('units.create');
    Route::livewire('units/{unit}/edit', Units\Form::class)->name('units.edit');

    Route::livewire('tenants', Tenants\Index::class)->name('tenants.index');
    Route::livewire('tenants/create', Tenants\Form::class)->name('tenants.create');
    Route::livewire('tenants/{tenant}', Tenants\Show::class)->name('tenants.show');
    Route::livewire('tenants/{tenant}/edit', Tenants\Form::class)->name('tenants.edit');

    Route::livewire('contracts', Contracts\Index::class)->name('contracts.index');
    Route::livewire('contracts/create', Contracts\Form::class)->name('contracts.create');
    Route::livewire('contracts/{contract}', Contracts\Show::class)->name('contracts.show');
    Route::livewire('contracts/{contract}/edit', Contracts\Form::class)->name('contracts.edit');

    Route::livewire('rent', Rent\Index::class)->name('rent.index');
    Route::livewire('rent/generate', Rent\Generate::class)->name('rent.generate');
    Route::livewire('rent/{charge}', Rent\Show::class)->name('rent.show');
});

require __DIR__.'/settings.php';
