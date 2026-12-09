<?php

use App\Http\Controllers\BackupsController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportsController;
use App\Livewire\Backups;
use App\Livewire\Contracts;
use App\Livewire\Dashboard;
use App\Livewire\Documents;
use App\Livewire\ExpenseCategories;
use App\Livewire\Expenses;
use App\Livewire\Properties;
use App\Livewire\Rent;
use App\Livewire\Reports;
use App\Livewire\Tenants;
use App\Livewire\Units;
use App\Livewire\Utilities;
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

    Route::livewire('electricity', Utilities\Meters\Index::class)->name('electricity.index');
    Route::livewire('electricity/meters/create', Utilities\Meters\Form::class)->name('electricity.meters.create');
    Route::livewire('electricity/meters/{meter}', Utilities\Meters\Show::class)->name('electricity.meters.show');
    Route::livewire('electricity/meters/{meter}/edit', Utilities\Meters\Form::class)->name('electricity.meters.edit');

    Route::livewire('water', Utilities\Meters\Index::class)->name('water.index');
    Route::livewire('water/meters/create', Utilities\Meters\Form::class)->name('water.meters.create');
    Route::livewire('water/meters/{meter}', Utilities\Meters\Show::class)->name('water.meters.show');
    Route::livewire('water/meters/{meter}/edit', Utilities\Meters\Form::class)->name('water.meters.edit');

    Route::livewire('utility-bills', Utilities\Bills\Index::class)->name('utility-bills.index');
    Route::livewire('utility-bills/create', Utilities\Bills\Form::class)->name('utility-bills.create');
    Route::livewire('utility-bills/{bill}', Utilities\Bills\Show::class)->name('utility-bills.show');
    Route::livewire('utility-bills/{bill}/edit', Utilities\Bills\Form::class)->name('utility-bills.edit');

    Route::livewire('expenses', Expenses\Index::class)->name('expenses.index');
    Route::livewire('expenses/create', Expenses\Form::class)->name('expenses.create');
    Route::livewire('expenses/{expense}', Expenses\Show::class)->name('expenses.show');
    Route::livewire('expenses/{expense}/edit', Expenses\Form::class)->name('expenses.edit');

    Route::livewire('expense-categories', ExpenseCategories\Index::class)->name('expense-categories.index');

    Route::livewire('documents', Documents\Index::class)->name('documents.index');
    Route::livewire('documents/create', Documents\Form::class)->name('documents.create');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::livewire('documents/{document}', Documents\Show::class)->name('documents.show');
    Route::livewire('documents/{document}/edit', Documents\Form::class)->name('documents.edit');

    Route::livewire('reports', Reports\Index::class)->name('reports.index');

    Route::get('exports', [ExportsController::class, 'index'])->name('exports.index');
    Route::get('exports/download', [ExportsController::class, 'download'])->name('exports.download');

    Route::livewire('backups', Backups\Index::class)->name('backups.index');
    Route::get('backups/{filename}', [BackupsController::class, 'download'])->name('backups.download');
});

require __DIR__.'/settings.php';
