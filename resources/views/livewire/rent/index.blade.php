<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('rent.title') }}</flux:heading>
            <flux:text class="mt-1">{{ $charges->total() }} {{ __('rent.title') }}</flux:text>
        </div>

        <flux:button :href="route('rent.generate')" wire:navigate icon="plus" variant="primary">
            {{ __('rent.generate') }}
        </flux:button>
    </div>

    @if ($filteredContract !== null)
        <flux:callout color="zinc" icon="funnel">
            <flux:callout.text>
                {{ __('rent.contract_filtered', ['name' => $filteredContract->unit->property->name.' · '.$filteredContract->unit->name.' · '.$filteredContract->tenant->full_name]) }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('rent.search_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="status" class="sm:max-w-48" aria-label="{{ __('rent.status') }}">
            <flux:select.option value="">{{ __('rent.all_statuses') }}</flux:select.option>
            @foreach ($statuses as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input
            wire:model.live="month"
            type="month"
            class="sm:max-w-48"
            aria-label="{{ __('rent.month') }}"
        />

        @if ($search !== '' || $status !== '' || $month !== '' || $contract !== '')
            <flux:button wire:click="clearFilters" icon="x-mark" variant="ghost">
                {{ __('common.reset') }}
            </flux:button>
        @endif
    </div>

    @if ($charges->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.banknotes class="size-6" />
                </div>

                <div>
                    <flux:heading>{{ $search !== '' || $status !== '' || $month !== '' ? __('rent.no_results') : __('rent.empty') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('rent.empty_description') }}</flux:text>
                </div>

                @if ($search === '' && $status === '' && $month === '')
                    <flux:button :href="route('rent.generate')" wire:navigate icon="plus" variant="primary">
                        {{ __('rent.generate') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$charges">
                <flux:table.columns>
                    <flux:table.column>{{ __('rent.period') }}</flux:table.column>
                    <flux:table.column>{{ __('rent.property') }}</flux:table.column>
                    <flux:table.column>{{ __('contracts.tenant') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('rent.expected_amount') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('rent.paid_amount') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('rent.balance') }}</flux:table.column>
                    <flux:table.column>{{ __('rent.status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('rent.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($charges as $charge)
                        @php($paid = (int) $charge->validPayments->sum('amount_centimes'))
                        @php($balance = max(0, $charge->expected_amount_centimes - $paid))
                        @php($chargeStatus = $charge->resolveStatus($paid))

                        <flux:table.row :key="$charge->id">
                            <flux:table.cell>
                                <a href="{{ route('rent.show', $charge) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $charge->billing_month->translatedFormat('F Y') }}
                                </a>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ __('rent.due_date') }} {{ $charge->due_date->translatedFormat('d M Y') }}
                                </span>
                            </flux:table.cell>

                            <flux:table.cell>
                                <a href="{{ route('properties.show', $charge->contract->unit->property) }}" wire:navigate class="text-sm text-zinc-900 hover:underline dark:text-white">
                                    {{ $charge->contract->unit->property->name }}
                                </a>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $charge->contract->unit->name }}</span>
                            </flux:table.cell>

                            <flux:table.cell>
                                <a href="{{ route('tenants.show', $charge->contract->tenant) }}" wire:navigate class="text-sm text-zinc-900 hover:underline dark:text-white">
                                    {{ $charge->contract->tenant->full_name }}
                                </a>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <x-money :centimes="$charge->expected_amount_centimes" />
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <x-money :centimes="$paid" />
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <x-money :centimes="$balance" />
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" :color="$chargeStatus->color()">{{ $chargeStatus->label() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <flux:button :href="route('rent.show', $charge)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('rent.view')" />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif
</div>
