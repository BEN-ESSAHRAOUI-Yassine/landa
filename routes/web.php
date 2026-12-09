<?php

use App\Http\Controllers\BackupsController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportsController;
use App\Livewire\Backups;
use App\Livewire\BillCategories;
use App\Livewire\Bills;
use App\Livewire\Contracts;
use App\Livewire\Dashboard;
use App\Livewire\Documents;
use App\Livewire\Payments;
use App\Livewire\Properties;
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

    Route::livewire('payments', Payments\Index::class)->name('payments.index');
    Route::livewire('payments/create', Payments\Form::class)->name('payments.create');
    Route::livewire('payments/{payment}', Payments\Show::class)->name('payments.show');
    Route::livewire('payments/{payment}/edit', Payments\Form::class)->name('payments.edit');

    Route::livewire('bills', Bills\Index::class)->name('bills.index');
    Route::livewire('bills/create', Bills\Form::class)->name('bills.create');
    Route::livewire('bills/{bill}', Bills\Show::class)->name('bills.show');
    Route::livewire('bills/{bill}/edit', Bills\Form::class)->name('bills.edit');

    Route::livewire('bill-categories', BillCategories\Index::class)->name('bill-categories.index');

    Route::livewire('electricity', Utilities\Meters\Index::class)->name('electricity.index');
    Route::livewire('electricity/meters/create', Utilities\Meters\Form::class)->name('electricity.meters.create');
    Route::livewire('electricity/meters/{meter}', Utilities\Meters\Show::class)->name('electricity.meters.show');
    Route::livewire('electricity/meters/{meter}/edit', Utilities\Meters\Form::class)->name('electricity.meters.edit');

    Route::livewire('water', Utilities\Meters\Index::class)->name('water.index');
    Route::livewire('water/meters/create', Utilities\Meters\Form::class)->name('water.meters.create');
    Route::livewire('water/meters/{meter}', Utilities\Meters\Show::class)->name('water.meters.show');
    Route::livewire('water/meters/{meter}/edit', Utilities\Meters\Form::class)->name('water.meters.edit');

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
