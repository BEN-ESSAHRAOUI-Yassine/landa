<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('dashboard.welcome', ['name' => auth()->user()->name]) }}</flux:heading>
            <flux:text class="mt-2 max-w-2xl">{{ __('dashboard.intro') }}</flux:text>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <flux:button :href="route('reports.index')" wire:navigate icon="chart-bar">{{ __('reports.view_reports') }}</flux:button>
            <flux:button :href="route('payments.create')" wire:navigate icon="plus" variant="primary">{{ __('payments.new_payment') }}</flux:button>
        </div>
    </div>

    <flux:card class="p-5">
        <div class="grid gap-4 md:grid-cols-3">
            <flux:select wire:model.live="periodPreset" :label="__('reports.period')">
                @foreach ($presets as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="propertyId" :label="__('reports.property')">
                <flux:select.option value="">{{ __('reports.all_properties') }}</flux:select.option>
                @foreach ($properties as $property)
                    <flux:select.option :value="(string) $property->id">{{ $property->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="flex flex-col justify-center">
                <flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.period_label') }}</flux:text>
                <flux:text class="mt-1 font-medium">{{ $period->label() }}</flux:text>
            </div>
        </div>
    </flux:card>

    <section>
        <flux:heading size="lg">{{ __('dashboard.portfolio_heading') }}</flux:heading>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('dashboard.total_properties') }}</flux:text><flux:heading size="lg" class="mt-1">{{ $kpis['total_properties'] }}</flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('dashboard.occupied_units') }}</flux:text><flux:heading size="lg" class="mt-1">{{ $kpis['occupied_units'] }}</flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('dashboard.vacant_units') }}</flux:text><flux:heading size="lg" class="mt-1">{{ $kpis['vacant_units'] }}</flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('dashboard.active_contracts') }}</flux:text><flux:heading size="lg" class="mt-1">{{ $kpis['active_contracts'] }}</flux:heading></flux:card>
        </div>
    </section>

    <section>
        <flux:heading size="lg">{{ __('reports.sections.payments') }}</flux:heading>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.payments_received') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['payments_received']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.rent_income') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['rent_income']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.included_water') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['included_water']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.included_electricity') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['included_electricity']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.included_other') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['included_other']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.supplements') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['supplements']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.unclassified') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['unclassified_payments']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.bill_expenses') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['bill_expenses']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.supplier_paid') }}</flux:text><flux:heading size="lg" class="mt-1 text-emerald-700 dark:text-emerald-300"><x-money :centimes="$kpis['supplier_paid_expenses']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.supplier_unpaid') }}</flux:text><flux:heading size="lg" class="mt-1 text-rose-700 dark:text-rose-300"><x-money :centimes="$kpis['supplier_unpaid_expenses']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.unknown_bills') }}</flux:text><flux:heading size="lg" class="mt-1">{{ $kpis['unknown_bills'] }}</flux:heading></flux:card>
        </div>
    </section>

    <section>
        <flux:heading size="lg">{{ __('reports.sections.allocations') }}</flux:heading>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.allocated_total') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['allocated_total']" /></flux:heading></flux:card>
            <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.outstanding') }}</flux:text><flux:heading size="lg" class="mt-1 text-rose-700 dark:text-rose-300"><x-money :centimes="$kpis['outstanding']" /></flux:heading></flux:card>
        </div>
    </section>

    <div class="grid gap-4 xl:grid-cols-2">
        <flux:card class="p-6">
            <flux:heading>{{ __('reports.charts.payments_vs_bills') }}</flux:heading>
            <div class="mt-4">
                <x-grouped-bar-chart
                    :labels="array_column($series, 'label')"
                    :series="[
                        ['label' => __('reports.payments_received'), 'color' => 'green', 'values' => array_column($series, 'payments_received')],
                        ['label' => __('reports.bill_expenses'), 'color' => 'rose', 'values' => array_column($series, 'bill_expenses')],
                    ]"
                    format="money"
                />
            </div>
        </flux:card>

        <flux:card class="p-6">
            <flux:heading>{{ __('reports.charts.rent_income') }}</flux:heading>
            <div class="mt-4">
                <x-bar-chart :series="array_map(fn (array $row): array => ['label' => $row['label'], 'value' => $row['rent_income']], $series)" format="money" color="violet" />
            </div>
        </flux:card>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <flux:card class="p-6">
            <flux:heading>{{ __('payments.title') }}</flux:heading>
            @if ($lists['payments']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_recent_activity') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['payments'] as $payment)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0"><p class="truncate text-sm font-medium">{{ $payment->tenant->full_name }}</p><p class="truncate text-xs text-zinc-500">{{ $payment->payment_date->translatedFormat('d M Y') }}</p></div>
                                <x-money :centimes="$payment->amount" class="shrink-0 text-sm font-medium" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>

        <flux:card class="p-6">
            <flux:heading>{{ __('bills.title') }}</flux:heading>
            @if ($lists['bills']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_recent_activity') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['bills'] as $bill)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0"><p class="truncate text-sm font-medium">{{ $bill->title }}</p><p class="truncate text-xs text-zinc-500">{{ $bill->billingPeriodLabel() }}</p></div>
                                <x-money :centimes="$bill->amount" class="shrink-0 text-sm font-medium" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>

        <flux:card class="p-6">
            <flux:heading>{{ __('reports.outstanding') }}</flux:heading>
            @if ($lists['outstanding_allocations']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_recent_activity') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['outstanding_allocations'] as $allocation)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0"><p class="truncate text-sm font-medium">{{ $allocation->tenant->full_name }}</p><p class="truncate text-xs text-zinc-500">{{ $allocation->bill->title }}</p></div>
                                <x-money :centimes="$allocation->balance()" class="shrink-0 text-sm font-medium text-rose-700 dark:text-rose-300" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>
    </div>
</div>