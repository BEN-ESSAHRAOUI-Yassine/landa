<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('dashboard.welcome', ['name' => auth()->user()->name]) }}</flux:heading>
            <flux:text class="mt-2 max-w-2xl">{{ __('dashboard.intro') }}</flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button :href="route('reports.index')" wire:navigate icon="chart-bar">
                {{ __('reports.view_reports') }}
            </flux:button>

            <flux:badge color="green" icon="check-circle">{{ __('dashboard.ready') }}</flux:badge>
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
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.period_label') }}</flux:text>
                <flux:text class="mt-1 font-medium text-zinc-900 dark:text-white">{{ $period->label() }}</flux:text>
            </div>
        </div>
    </flux:card>

    <section>
        <flux:heading size="lg">{{ __('dashboard.portfolio_heading') }}</flux:heading>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('dashboard.total_properties') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $kpis['total_properties'] }}</flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('dashboard.occupied_units') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $kpis['occupied_units'] }}</flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('dashboard.vacant_units') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $kpis['vacant_units'] }}</flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('dashboard.active_contracts') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $kpis['active_contracts'] }}</flux:heading>
            </flux:card>
        </div>
    </section>

    <section>
        <div class="flex flex-wrap items-center gap-2">
            <flux:heading size="lg">{{ __('reports.basis_cash') }}</flux:heading>
            <flux:badge size="sm" color="green">{{ __('reports.basis_cash') }}</flux:badge>
        </div>
        <flux:text class="mt-1">{{ __('reports.cash_hint') }}</flux:text>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.collected') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['collected_rent']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.electricity') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['electricity_payments']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.water') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['water_payments']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.expenses.paid_total') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['expenses_paid']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.performance.net_cash_flow') }}</flux:text>
                <flux:heading size="lg" class="mt-1 {{ $kpis['net_cash_flow'] < 0 ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                    <x-money :centimes="$kpis['net_cash_flow']" />
                </flux:heading>
            </flux:card>
        </div>
    </section>

    <section>
        <div class="flex flex-wrap items-center gap-2">
            <flux:heading size="lg">{{ __('reports.basis_obligation') }}</flux:heading>
            <flux:badge size="sm" color="amber" class="!text-amber-800">{{ __('reports.basis_obligation') }}</flux:badge>
        </div>
        <flux:text class="mt-1">{{ __('reports.obligation_hint') }}</flux:text>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.expected') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['expected_rent']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.outstanding') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$kpis['outstanding_rent']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.collection_rate') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ number_format($kpis['collection_rate'], 1, ',', ' ') }} %</flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.expenses.unknown_count') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $kpis['unknown_expenses'] }}</flux:heading>
            </flux:card>
        </div>
    </section>

    <div class="grid gap-4 xl:grid-cols-2">
        <flux:card class="p-6">
            <flux:heading>{{ __('reports.rent.chart_title') }}</flux:heading>
            <flux:text class="mt-1">{{ __('dashboard.chart_hint', ['period' => $chartPeriod->label()]) }}</flux:text>

            <div class="mt-4">
                <x-grouped-bar-chart
                    :labels="array_column($series, 'label')"
                    :series="[
                        ['label' => __('reports.rent.expected_short'), 'color' => 'amber', 'values' => array_column($series, 'expected_rent')],
                        ['label' => __('reports.rent.collected_short'), 'color' => 'green', 'values' => array_column($series, 'collected_rent')],
                    ]"
                    format="money"
                />
            </div>
        </flux:card>

        <flux:card class="p-6">
            <flux:heading>{{ __('dashboard.net_flow_chart') }}</flux:heading>
            <flux:text class="mt-1">{{ __('reports.basis_cash') }}</flux:text>

            <div class="mt-4">
                <x-bar-chart
                    :series="array_map(fn (array $row): array => ['label' => $row['label'], 'value' => $row['net_cash_flow']], $series)"
                    format="money"
                    color="violet"
                />
            </div>
        </flux:card>
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
        <flux:card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <flux:heading>{{ __('dashboard.recent_rent_payments') }}</flux:heading>
                <flux:button :href="route('rent.index')" wire:navigate size="sm" variant="ghost" icon="arrow-right">{{ __('dashboard.view_all') }}</flux:button>
            </div>

            @if ($lists['rent_payments']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_recent_activity') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['rent_payments'] as $payment)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $payment->charge->contract->tenant->full_name }}</p>
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $payment->charge->contract->unit->property->name }} · {{ $payment->payment_date->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-money :centimes="$payment->amount_centimes" class="shrink-0 text-sm font-medium" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>

        <flux:card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <flux:heading>{{ __('dashboard.overdue_rent') }}</flux:heading>
                <flux:button :href="route('rent.index', ['status' => 'overdue'])" wire:navigate size="sm" variant="ghost" icon="arrow-right">{{ __('dashboard.view_all') }}</flux:button>
            </div>

            @if ($lists['overdue_charges']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_overdue_rent') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['overdue_charges'] as $charge)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $charge->contract->tenant->full_name }}</p>
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $charge->contract->unit->property->name }} · {{ __('dashboard.due_on', ['date' => $charge->due_date->translatedFormat('d M Y')]) }}</p>
                                </div>
                                <x-money :centimes="$charge->balanceCentimes()" class="shrink-0 text-sm font-medium text-rose-700 dark:text-rose-300" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>

        <flux:card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <flux:heading>{{ __('dashboard.recent_expenses') }}</flux:heading>
                <flux:button :href="route('expenses.index')" wire:navigate size="sm" variant="ghost" icon="arrow-right">{{ __('dashboard.view_all') }}</flux:button>
            </div>

            @if ($lists['expenses']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_recent_activity') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['expenses'] as $expense)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $expense->description }}</p>
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $expense->expense_date->translatedFormat('d M Y') }}
                                        @if ($expense->category !== null) · {{ $expense->category->name }} @endif
                                    </p>
                                </div>

                                @if ($expense->amount_centimes === null)
                                    <flux:badge size="sm" color="blue">{{ __('reports.unknown_amount_indicator') }}</flux:badge>
                                @else
                                    <x-money :centimes="$expense->amount_centimes" class="shrink-0 text-sm font-medium" />
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>

        <flux:card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <flux:heading>{{ __('dashboard.unpaid_utilities') }}</flux:heading>
                <flux:button :href="route('utility-bills.index', ['status' => 'overdue'])" wire:navigate size="sm" variant="ghost" icon="arrow-right">{{ __('dashboard.view_all') }}</flux:button>
            </div>

            @if ($lists['unpaid_bills']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_unpaid_utilities') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['unpaid_bills'] as $bill)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $bill->utility_type->label() }} · {{ $bill->property?->name ?? $bill->unit?->property?->name ?? '—' }}</p>
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $bill->due_date?->translatedFormat('d M Y') ?? '—' }}</p>
                                </div>
                                <x-money :centimes="$bill->balanceCentimes()" class="shrink-0 text-sm font-medium text-rose-700 dark:text-rose-300" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <flux:card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <flux:heading>{{ __('dashboard.recent_utility_payments') }}</flux:heading>
                <flux:button :href="route('utility-bills.index')" wire:navigate size="sm" variant="ghost" icon="arrow-right">{{ __('dashboard.view_all') }}</flux:button>
            </div>

            @if ($lists['utility_payments']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_recent_activity') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['utility_payments'] as $payment)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $payment->bill->utility_type->label() }} · {{ $payment->bill->property?->name ?? $payment->bill->unit?->property?->name ?? '—' }}</p>
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $payment->payment_date->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-money :centimes="$payment->amount_centimes" class="shrink-0 text-sm font-medium" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>

        <flux:card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <flux:heading>{{ __('dashboard.upcoming_due') }}</flux:heading>
                <flux:button :href="route('rent.index')" wire:navigate size="sm" variant="ghost" icon="arrow-right">{{ __('dashboard.view_all') }}</flux:button>
            </div>

            @if ($lists['upcoming_charges']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_upcoming_due') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['upcoming_charges'] as $charge)
                        <li class="py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $charge->contract->tenant->full_name }}</p>
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $charge->contract->unit->property->name }} · {{ __('dashboard.due_on', ['date' => $charge->due_date->translatedFormat('d M Y')]) }}</p>
                                </div>
                                <x-money :centimes="$charge->balanceCentimes()" class="shrink-0 text-sm font-medium" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>

        <flux:card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <flux:heading>{{ __('dashboard.recent_documents') }}</flux:heading>
                <flux:button :href="route('documents.index')" wire:navigate size="sm" variant="ghost" icon="arrow-right">{{ __('dashboard.view_all') }}</flux:button>
            </div>

            @if ($lists['documents']->isEmpty())
                <flux:text class="mt-3">{{ __('dashboard.no_recent_documents') }}</flux:text>
            @else
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($lists['documents'] as $document)
                        <li class="py-2.5">
                            <a href="{{ route('documents.show', $document) }}" wire:navigate class="flex items-start gap-2.5">
                                <flux:icon :icon="$document->category->icon()" class="mt-0.5 size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />

                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $document->original_filename }}</span>
                                    <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $document->category->label() }} · {{ $document->uploaded_at->translatedFormat('d M Y') }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>
    </div>

    <section>
        <flux:heading size="lg">{{ __('dashboard.status_heading') }}</flux:heading>
        <flux:text class="mt-1">{{ __('dashboard.status_description') }}</flux:text>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($status as $item)
                <flux:card class="p-4" wire:key="status-{{ $item['label'] }}">
                    <flux:text class="text-xs font-medium uppercase tracking-wide">{{ __($item['label']) }}</flux:text>
                    <flux:text class="mt-1 font-medium text-zinc-900 dark:text-white">{{ $item['value'] }}</flux:text>
                </flux:card>
            @endforeach
        </div>
    </section>

    <flux:card class="p-6">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <flux:heading>{{ __('dashboard.account_heading') }}</flux:heading>
                <flux:text class="mt-1">{{ __('dashboard.account_description') }}</flux:text>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('profile.edit')" wire:navigate icon="user-circle">
                    {{ __('dashboard.edit_profile') }}
                </flux:button>

                <flux:button :href="route('security.edit')" wire:navigate icon="shield-check" variant="ghost">
                    {{ __('common.security') }}
                </flux:button>
            </div>
        </div>
    </flux:card>
</div>