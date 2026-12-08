<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(): View
    {
        $database = (string) config('database.default');

        return view('livewire.dashboard', [
            'status' => [
                [
                    'label' => 'dashboard.owner',
                    'value' => auth()->user()->email,
                ],
                [
                    'label' => 'dashboard.database',
                    'value' => $database === 'sqlite' ? 'SQLite' : ucfirst($database),
                ],
                [
                    'label' => 'dashboard.currency',
                    'value' => config('property.currency.code').' · '.config('property.currency.symbol'),
                ],
                [
                    'label' => 'dashboard.timezone',
                    'value' => config('app.timezone'),
                ],
                [
                    'label' => 'dashboard.language',
                    'value' => config('property.locales.'.config('app.locale'), config('app.locale')),
                ],
                [
                    'label' => 'dashboard.documents',
                    'value' => __('dashboard.storage_private'),
                ],
            ],
        ]);
    }
}
