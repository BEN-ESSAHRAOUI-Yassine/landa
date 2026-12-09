<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('utilities.bills') }}</flux:heading>
            <flux:text class="mt-1">{{ __('utilities.bills_description') }}</flux:text>
        </div>

        <flux:button :href="route('utility-bills.create')" wire:navigate icon="plus" variant="primary">
            {{ __('utilities.new_bill') }}
        </flux:button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.expected_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$expectedTotal" /></flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.paid_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$paidTotal" /></flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.unknown_amount_count') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ $unknownCount }}</flux:heading>
        </flux:card>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('utilities.search_bills_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="type" class="sm:max-w-40" aria-label="{{ __('utilities.type') }}">
            <flux:select.option value="">{{ __('utilities.all_types') }}</flux:select.option>
            @foreach ($types as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="status" class="sm:max-w-48" aria-label="{{ __('utilities.status') }}">
            <flux:select.option value="">{{ __('utilities.all_statuses') }}</flux:select.option>
            @foreach ($statuses as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="property" class="sm:max-w-56" aria-label="{{ __('utilities.property') }}">
            <flux:select.option value="">{{ __('utilities.all_properties') }}</flux:select.option>
            @foreach ($properties as $option)
                <flux:select.option :value="(string) $option->id">{{ $option->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model.live="month" type="month" class="sm:max-w-44" aria-label="{{ __('utilities.month') }}" />

        @if ($search !== '' || $type !== '' || $status !== '' || $property !== '' || $month !== '')
            <flux:button wire:click="clearFilters" icon="x-mark" variant="ghost">
                {{ __('common.reset') }}
            </flux:button>
        @endif
    </div>

    @if ($bills->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.document-currency-dollar class="size-6" />
                </div>

                <div>
                    <flux:heading>{{ $search !== '' || $type !== '' || $status !== '' || $property !== '' || $month !== '' ? __('utilities.no_results') : __('utilities.no_bills') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('utilities.no_bills_description') }}</flux:text>
                </div>

                @if ($search === '' && $type === '' && $status === '' && $property === '' && $month === '')
                    <flux:button :href="route('utility-bills.create')" wire:navigate icon="plus" variant="primary">
                        {{ __('utilities.new_bill') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$bills">
                <flux:table.columns>
                    <flux:table.column>{{ __('utilities.invoice_number') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.type') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.location') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.period') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.due_date') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('utilities.amount') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('utilities.balance') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('utilities.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($bills as $bill)
                        @php($status = $bill->resolveStatus())

                        <flux:table.row :key="$bill->id">
                            <flux:table.cell>
                                <a href="{{ route('utility-bills.show', $bill) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $bill->invoice_number ?: '—' }}
                                </a>
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" color="blue">{{ $bill->utility_type->label() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell>
                                {{ $bill->unit?->property?->name ?? $bill->property?->name }}

                                @if ($bill->unit !== null)
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $bill->unit->name }}</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>
                                {{ $bill->period_start?->translatedFormat('d M Y') ?? '—' }}
                                →
                                {{ $bill->period_end?->translatedFormat('d M Y') ?? '—' }}
                            </flux:table.cell>

                            <flux:table.cell>{{ $bill->due_date?->translatedFormat('d M Y') ?? '—' }}</flux:table.cell>

                            <flux:table.cell align="end"><x-money :centimes="$bill->amount_centimes" /></flux:table.cell>

                            <flux:table.cell align="end"><x-money :centimes="$bill->balanceCentimes()" /></flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" :color="$status->color()">{{ $status->label() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <flux:button :href="route('utility-bills.show', $bill)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('utilities.view')" />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif
</div>
