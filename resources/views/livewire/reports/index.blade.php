<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('reports.title') }}</flux:heading>
            <flux:text class="mt-1">{{ __('reports.description') }}</flux:text>
        </div>

        <flux:badge color="zinc" icon="calendar-days">{{ $period->label() }}</flux:badge>
    </div>

    <flux:card class="space-y-4 p-5">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <flux:select wire:model.live="section" :label="__('reports.title')">
                @foreach ($sections as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>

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

            @if ($section === 'expenses')
                <flux:select wire:model.live="categoryId" :label="__('reports.category')">
                    <flux:select.option value="">{{ __('reports.all_categories') }}</flux:select.option>
                    @foreach ($categories as $category)
                        <flux:select.option :value="(string) $category->id">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @elseif ($section === 'utility')
                <flux:select wire:model.live="utilityType" :label="__('reports.utility_type')">
                    <flux:select.option value="">{{ __('reports.all_utilities') }}</flux:select.option>
                    @foreach ($utilityTypes as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            @else
                <div class="flex items-end">
                    <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">{{ $period->label() }}</flux:text>
                </div>
            @endif
        </div>

        @if ($periodPreset === 'custom')
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model.live="from" type="date" :label="__('reports.from')" />
                <flux:input wire:model.live="to" type="date" :label="__('reports.to')" />
            </div>
        @endif

        <flux:text class="text-xs">{{ __('reports.filter_hint') }}</flux:text>
    </flux:card>

    @if ($section === 'rent')
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.expected') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['expected']" /></flux:heading>
                <flux:badge size="sm" color="amber" class="mt-2 !text-amber-800">{{ __('reports.basis_obligation') }}</flux:badge>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.collected') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['collected']" /></flux:heading>
                <flux:badge size="sm" color="green" class="mt-2">{{ __('reports.basis_cash') }}</flux:badge>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.outstanding') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['outstanding']" /></flux:heading>
                <flux:badge size="sm" color="zinc" class="mt-2">{{ __('reports.basis_obligation') }}</flux:badge>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.overdue') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['overdue']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.rent.collection_rate') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ number_format($data['collection_rate'], 1, ',', ' ') }} %</flux:heading>
            </flux:card>
        </div>

        <flux:card class="p-6">
            <flux:heading>{{ __('reports.rent.chart_title') }}</flux:heading>

            <div class="mt-4">
                <x-grouped-bar-chart
                    :labels="array_column($data['by_property'], 'label')"
                    :series="[
                        ['label' => __('reports.rent.expected_short'), 'color' => 'amber', 'values' => array_column($data['by_property'], 'expected')],
                        ['label' => __('reports.rent.collected_short'), 'color' => 'green', 'values' => array_column($data['by_property'], 'collected')],
                    ]"
                    format="money"
                />
            </div>
        </flux:card>

        <div class="grid gap-4 xl:grid-cols-2">
            <flux:card class="p-0">
                <div class="p-6 pb-0">
                    <flux:heading>{{ __('reports.rent.by_property') }}</flux:heading>
                </div>

                <flux:table class="mt-3">
                    <flux:table.columns>
                        <flux:table.column>{{ __('reports.property') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.rent.expected_short') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.rent.collected_short') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.rent.outstanding_short') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($data['by_property'] as $row)
                            <flux:table.row :key="'property-'.$row['id']">
                                <flux:table.cell>{{ $row['label'] }}</flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['expected'] ?? 0" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['collected'] ?? 0" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['outstanding'] ?? 0" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="4">{{ __('reports.no_data') }}</flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </flux:card>

            <flux:card class="p-0">
                <div class="p-6 pb-0">
                    <flux:heading>{{ __('reports.rent.by_tenant') }}</flux:heading>
                </div>

                <flux:table class="mt-3">
                    <flux:table.columns>
                        <flux:table.column>{{ __('reports.rent.tenant') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.rent.expected_short') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.rent.collected_short') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($data['by_tenant'] as $row)
                            <flux:table.row :key="'tenant-'.$row['id']">
                                <flux:table.cell>{{ $row['label'] }}</flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['expected'] ?? 0" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['collected'] ?? 0" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="3">{{ __('reports.no_data') }}</flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        </div>
    @endif

    @if ($section === 'utility')
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.invoices') }} · {{ __('reports.utility.electricity') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['invoices']['electricity'] ?? 0" /></flux:heading>
                <flux:badge size="sm" color="amber" class="mt-2 !text-amber-800">{{ __('reports.basis_invoice') }}</flux:badge>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.payments') }} · {{ __('reports.utility.electricity') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['payments']['electricity'] ?? 0" /></flux:heading>
                <flux:badge size="sm" color="green" class="mt-2">{{ __('reports.basis_cash') }}</flux:badge>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.outstanding') }} · {{ __('reports.utility.electricity') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['outstanding']['electricity'] ?? 0" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.consumption') }} · {{ __('reports.utility.electricity') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ \App\Support\Quantity::format($data['consumption']['electricity'] ?? 0) }} {{ \App\Enums\UtilityType::Electricity->unit() }}</flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.invoices') }} · {{ __('reports.utility.water') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['invoices']['water'] ?? 0" /></flux:heading>
                <flux:badge size="sm" color="amber" class="mt-2 !text-amber-800">{{ __('reports.basis_invoice') }}</flux:badge>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.payments') }} · {{ __('reports.utility.water') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['payments']['water'] ?? 0" /></flux:heading>
                <flux:badge size="sm" color="green" class="mt-2">{{ __('reports.basis_cash') }}</flux:badge>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.outstanding') }} · {{ __('reports.utility.water') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['outstanding']['water'] ?? 0" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.utility.consumption') }} · {{ __('reports.utility.water') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ \App\Support\Quantity::format($data['consumption']['water'] ?? 0) }} {{ \App\Enums\UtilityType::Water->unit() }}</flux:heading>
            </flux:card>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <flux:card class="p-6">
                <flux:heading>{{ __('reports.utility.invoices_chart_title') }}</flux:heading>

                <div class="mt-4">
                    <x-bar-chart
                        :series="[
                            ['label' => __('reports.utility.electricity'), 'value' => $data['invoices']['electricity'] ?? 0],
                            ['label' => __('reports.utility.water'), 'value' => $data['invoices']['water'] ?? 0],
                        ]"
                        format="money"
                        color="amber"
                    />
                </div>
            </flux:card>

            <flux:card class="p-6">
                <flux:heading>{{ __('reports.utility.payments') }}</flux:heading>

                <div class="mt-4">
                    <x-bar-chart
                        :series="[
                            ['label' => __('reports.utility.electricity'), 'value' => $data['payments']['electricity'] ?? 0],
                            ['label' => __('reports.utility.water'), 'value' => $data['payments']['water'] ?? 0],
                        ]"
                        format="money"
                        color="green"
                    />
                </div>
            </flux:card>
        </div>

        <flux:card class="p-0">
            <div class="p-6 pb-0">
                <flux:heading>{{ __('reports.sections.utility') }}</flux:heading>
            </div>

            <flux:table class="mt-3">
                <flux:table.columns>
                    <flux:table.column>{{ __('reports.utility_type') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.utility.invoice_count') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.utility.unknown_count') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.utility.invoices') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.utility.payments') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.utility.outstanding') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.utility.consumption') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ([\App\Enums\UtilityType::Electricity, \App\Enums\UtilityType::Water] as $type)
                        <flux:table.row :key="'utility-'.$type->value">
                            <flux:table.cell>
                                <span class="inline-flex items-center gap-2">
                                    <flux:icon :icon="$type->icon()" class="size-4 text-zinc-500 dark:text-zinc-400" />
                                    {{ $type->label() }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell align="end">{{ $data['invoice_counts'][$type->value] ?? 0 }}</flux:table.cell>
                            <flux:table.cell align="end">{{ $data['unknown_counts'][$type->value] ?? 0 }}</flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['invoices'][$type->value] ?? 0" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['payments'][$type->value] ?? 0" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['outstanding'][$type->value] ?? 0" /></flux:table.cell>
                            <flux:table.cell align="end">{{ \App\Support\Quantity::format($data['consumption'][$type->value] ?? 0) }} {{ $type->unit() }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif

    @if ($section === 'expenses')
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.expenses.known_total') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['known_total']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.expenses.paid_total') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['paid_total']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.expenses.unpaid_total') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['unpaid_total']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.expenses.paid_count') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $data['paid_count'] }}</flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.expenses.unpaid_count') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $data['unpaid_count'] }}</flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.expenses.unknown_count') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $data['unknown_count'] }}</flux:heading>
            </flux:card>
        </div>

        <flux:card class="p-6">
            <flux:heading>{{ __('reports.expenses.chart_title') }}</flux:heading>

            <div class="mt-4">
                <x-bar-chart
                    :series="array_map(fn (array $row): array => ['label' => $row['label'], 'value' => $row['known'] ?? 0], $data['by_category'])"
                    format="money"
                    color="rose"
                />
            </div>
        </flux:card>

        <div class="grid gap-4 xl:grid-cols-2">
            <flux:card class="p-0">
                <div class="p-6 pb-0">
                    <flux:heading>{{ __('reports.expenses.by_category') }}</flux:heading>
                </div>

                <flux:table class="mt-3">
                    <flux:table.columns>
                        <flux:table.column>{{ __('reports.expenses.category') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.expenses.count') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.expenses.known') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($data['by_category'] as $row)
                            <flux:table.row :key="'category-'.$row['id']">
                                <flux:table.cell>{{ $row['label'] }}</flux:table.cell>
                                <flux:table.cell align="end">{{ $row['count'] ?? 0 }}</flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['known'] ?? 0" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="3">{{ __('reports.no_data') }}</flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </flux:card>

            <flux:card class="p-0">
                <div class="p-6 pb-0">
                    <flux:heading>{{ __('reports.expenses.by_property') }}</flux:heading>
                </div>

                <flux:table class="mt-3">
                    <flux:table.columns>
                        <flux:table.column>{{ __('reports.property') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.expenses.count') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.expenses.known') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.expenses.paid') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($data['by_property'] as $row)
                            <flux:table.row :key="'expense-property-'.$row['id']">
                                <flux:table.cell>{{ $row['label'] }}</flux:table.cell>
                                <flux:table.cell align="end">{{ $row['count'] ?? 0 }}</flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['known'] ?? 0" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['paid'] ?? 0" /></flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="4">{{ __('reports.no_data') }}</flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        </div>

        <flux:card class="p-0">
            <div class="p-6 pb-0">
                <flux:heading>{{ __('reports.expenses.by_month') }}</flux:heading>
            </div>

            <flux:table class="mt-3">
                <flux:table.columns>
                    <flux:table.column>{{ __('reports.annual.month') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.expenses.count') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('reports.expenses.known') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($data['by_month'] as $row)
                        <flux:table.row :key="'month-'.$row['id']">
                            <flux:table.cell>{{ $row['label'] }}</flux:table.cell>
                            <flux:table.cell align="end">{{ $row['count'] ?? 0 }}</flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$row['known'] ?? 0" /></flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="3">{{ __('reports.no_data') }}</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif

    @if ($section === 'performance')
        <flux:callout color="zinc" icon="information-circle">
            <flux:callout.text>{{ __('reports.performance.hint') }}</flux:callout.text>
        </flux:callout>

        <flux:card class="p-6">
            <flux:heading>{{ __('reports.performance.chart_title') }}</flux:heading>

            <div class="mt-4">
                <x-bar-chart
                    :series="array_map(fn (array $row): array => ['label' => $row['property'], 'value' => $row['net_cash_flow']], $data['rows'])"
                    format="money"
                    color="violet"
                />
            </div>
        </flux:card>

        <flux:card class="p-0">
            <div class="overflow-x-auto">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('reports.performance.property') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.performance.rent_charged') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.performance.rent_collected') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.performance.utility_payments') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.performance.expenses_paid') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.performance.net_cash_flow') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.performance.outstanding_rent') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.performance.outstanding_utility') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.performance.unknown_expenses') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($data['rows'] as $row)
                            <flux:table.row :key="'performance-'.$row['property_id']">
                                <flux:table.cell class="font-medium">{{ $row['property'] }}</flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['rent_charged']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['rent_collected']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['utility_payments']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['expenses_paid']" /></flux:table.cell>
                                <flux:table.cell align="end" class="{{ $row['net_cash_flow'] < 0 ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                                    <x-money :centimes="$row['net_cash_flow']" />
                                </flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['outstanding_rent']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['outstanding_utility']" /></flux:table.cell>
                                <flux:table.cell align="end">{{ $row['unknown_expenses'] }}</flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="9">{{ __('reports.no_data') }}</flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>

                    @if (count($data['rows']) > 0)
                        <flux:table.rows>
                            <flux:table.row class="font-medium">
                                <flux:table.cell>{{ __('reports.performance.totals') }}</flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$data['totals']['rent_charged']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$data['totals']['rent_collected']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$data['totals']['utility_payments']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$data['totals']['expenses_paid']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$data['totals']['net_cash_flow']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$data['totals']['outstanding_rent']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$data['totals']['outstanding_utility']" /></flux:table.cell>
                                <flux:table.cell align="end">{{ $data['totals']['unknown_expenses'] }}</flux:table.cell>
                            </flux:table.row>
                        </flux:table.rows>
                    @endif
                </flux:table>
            </div>
        </flux:card>
    @endif

    @if ($section === 'annual')
        <flux:callout color="zinc" icon="calendar-days">
            <flux:callout.text>{{ __('reports.annual.hint') }}</flux:callout.text>
        </flux:callout>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.annual.year') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $data['year'] }}</flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.annual.outstanding_at_end') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['outstanding_rent']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.performance.outstanding_utility') }}</flux:text>
                <flux:heading size="lg" class="mt-1"><x-money :centimes="$data['outstanding_utility']" /></flux:heading>
            </flux:card>

            <flux:card class="p-5">
                <flux:text class="text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('reports.annual.unknown_expenses') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $data['unknown_expenses'] }}</flux:heading>
            </flux:card>
        </div>

        <flux:card class="p-6">
            <flux:heading>{{ __('reports.annual.chart_title') }}</flux:heading>

            <div class="mt-4">
                <x-bar-chart
                    :series="array_map(fn (array $row): array => ['label' => $row['label'], 'value' => $row['collected_rent']], $data['months'])"
                    format="money"
                    color="green"
                />
            </div>
        </flux:card>

        <flux:card class="p-0">
            <div class="overflow-x-auto">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('reports.annual.month') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.annual.expected_rent') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.annual.collected_rent') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.annual.electricity') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.annual.water') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.annual.expenses') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('reports.annual.net_cash_flow') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($data['months'] as $row)
                            <flux:table.row :key="'annual-'.$row['key']">
                                <flux:table.cell>{{ $row['label'] }}</flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['expected_rent']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['collected_rent']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['electricity_payments']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['water_payments']" /></flux:table.cell>
                                <flux:table.cell align="end"><x-money :centimes="$row['expenses_paid']" /></flux:table.cell>
                                <flux:table.cell align="end" class="{{ $row['net_cash_flow'] < 0 ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                                    <x-money :centimes="$row['net_cash_flow']" />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>

                    <flux:table.rows>
                        <flux:table.row class="font-medium">
                            <flux:table.cell>{{ __('reports.annual.totals') }}</flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['totals']['expected_rent']" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['totals']['collected_rent']" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['totals']['electricity_payments']" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['totals']['water_payments']" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['totals']['expenses_paid']" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$data['totals']['net_cash_flow']" /></flux:table.cell>
                        </flux:table.row>
                    </flux:table.rows>
                </flux:table>
            </div>
        </flux:card>
    @endif
</div>