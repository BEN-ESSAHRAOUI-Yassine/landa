<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('reports.title') }}</flux:heading>
            <flux:text class="mt-1">{{ __('reports.description') }}</flux:text>
        </div>
        <flux:badge color="zinc" icon="calendar-days">{{ $period->label() }}</flux:badge>
    </div>

    <flux:card class="space-y-4 p-5">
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
        @if ($periodPreset === 'custom')
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model.live="from" type="date" :label="__('reports.from')" />
                <flux:input wire:model.live="to" type="date" :label="__('reports.to')" />
            </div>
        @endif
        <flux:text class="text-xs">{{ __('reports.filter_hint') }}</flux:text>
    </flux:card>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.payments_received') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['payments_received']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.rent_income') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['rent_income']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.included_water') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['included_water']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.included_electricity') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['included_electricity']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.included_other') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['included_other']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.supplements') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['supplements']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.supplier_paid') }}</flux:text><flux:heading size="lg" class="mt-1 text-emerald-700 dark:text-emerald-300"><x-money :centimes="$kpis['supplier_paid_expenses']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.supplier_unpaid') }}</flux:text><flux:heading size="lg" class="mt-1 text-rose-700 dark:text-rose-300"><x-money :centimes="$kpis['supplier_unpaid_expenses']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.bill_expenses') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['bill_expenses']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.allocated_total') }}</flux:text><flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['allocated_total']" /></flux:heading></flux:card>
        <flux:card class="p-5"><flux:text class="text-xs uppercase text-zinc-500">{{ __('reports.outstanding') }}</flux:text><flux:heading size="lg" class="mt-1 text-rose-700 dark:text-rose-300"><x-money :centimes="$kpis['outstanding']" /></flux:heading></flux:card>
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
        <flux:card class="p-6">
            <div>
                <flux:heading>{{ __('reports.bills_by_meter') }}</flux:heading>
                <flux:text class="mt-1">{{ __('reports.bills_by_meter_hint') }}</flux:text>
            </div>
            <div class="mt-4">
                @if ($billsByMeter === [])
                    <flux:text>{{ __('reports.no_data') }}</flux:text>
                @else
                    <x-bar-chart :series="array_map(fn (array $row): array => ['label' => $row['label'], 'value' => $row['amount']], $billsByMeter)" format="money" color="sky" />
                @endif
            </div>
        </flux:card>

        <flux:card class="p-6">
            <div>
                <flux:heading>{{ __('reports.supplier_payments_by_date') }}</flux:heading>
                <flux:text class="mt-1">{{ __('reports.supplier_payments_by_date_hint') }}</flux:text>
            </div>
            <div class="mt-4">
                @if ($supplierPayments === [])
                    <flux:text>{{ __('reports.no_data') }}</flux:text>
                @else
                    <x-bar-chart :series="array_map(fn (array $row): array => ['label' => $row['label'], 'value' => $row['amount']], $supplierPayments)" format="money" color="green" />
                @endif
            </div>
        </flux:card>
    </div>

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

    <flux:card class="p-0">
        <div class="p-6 pb-0"><flux:heading>{{ __('reports.monthly_detail') }}</flux:heading></div>
        <flux:table class="mt-3">
            <flux:table.columns>
                <flux:table.column>{{ __('reports.month') }}</flux:table.column>
                <flux:table.column align="end">{{ __('reports.payments_received') }}</flux:table.column>
                <flux:table.column align="end">{{ __('reports.rent_income') }}</flux:table.column>
                <flux:table.column align="end">{{ __('reports.bill_expenses') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($series as $row)
                    <flux:table.row :key="$row['key']">
                        <flux:table.cell>{{ $row['label'] }}</flux:table.cell>
                        <flux:table.cell align="end"><x-money :centimes="$row['payments_received']" /></flux:table.cell>
                        <flux:table.cell align="end"><x-money :centimes="$row['rent_income']" /></flux:table.cell>
                        <flux:table.cell align="end"><x-money :centimes="$row['bill_expenses']" /></flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:card class="p-0">
        <div class="p-6 pb-0"><flux:heading>{{ __('reports.outstanding_allocations') }}</flux:heading></div>
        @if ($outstanding->isEmpty())
            <flux:text class="p-6">{{ __('reports.no_data') }}</flux:text>
        @else
            <flux:table class="mt-3">
                <flux:table.columns>
                    <flux:table.column>{{ __('bills.tenant') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.title_label') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.allocated') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.outstanding') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($outstanding as $allocation)
                        <flux:table.row :key="$allocation->id">
                            <flux:table.cell>{{ $allocation->tenant->full_name }}</flux:table.cell>
                            <flux:table.cell>{{ $allocation->bill->title }}</flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$allocation->amount" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$allocation->balance()" /></flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </flux:card>
</div>