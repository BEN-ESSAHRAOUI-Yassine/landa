<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('payments.title') }}</flux:heading>
            <flux:text class="mt-1">{{ __('payments.description') }}</flux:text>
        </div>

        <flux:button :href="route('payments.create')" wire:navigate icon="plus" variant="primary">
            {{ __('payments.new_payment') }}
        </flux:button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('payments.total_received') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$totalReceived" /></flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('payments.payment_count') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ $paymentCount }}</flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('payments.unclassified_count') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ $unclassifiedCount }}</flux:heading>
            <flux:text class="mt-1 text-xs">{{ __('payments.unclassified_hint') }}</flux:text>
        </flux:card>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('payments.search_placeholder')" icon="magnifying-glass" class="sm:max-w-xs" />

        <flux:select wire:model.live="tenant" class="sm:max-w-56" aria-label="{{ __('payments.tenant') }}">
            <flux:select.option value="">{{ __('payments.all_tenants') }}</flux:select.option>
            @foreach ($tenants as $option)
                <flux:select.option :value="(string) $option->id">{{ $option->full_name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model.live="month" type="month" class="sm:max-w-40" aria-label="{{ __('payments.month') }}" />

        @if ($hasFilters)
            <flux:button wire:click="clearFilters" icon="x-mark" variant="ghost">{{ __('payments.reset') }}</flux:button>
        @endif
    </div>

    @if ($payments->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.banknotes class="size-6" />
                </div>
                <div>
                    <flux:heading>{{ $hasFilters ? __('payments.no_results') : __('payments.no_payments') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('payments.no_payments_hint') }}</flux:text>
                </div>
                @if (! $hasFilters)
                    <flux:button :href="route('payments.create')" wire:navigate icon="plus" variant="primary">{{ __('payments.new_payment') }}</flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$payments">
                <flux:table.columns>
                    <flux:table.column>{{ __('payments.payment_date') }}</flux:table.column>
                    <flux:table.column>{{ __('payments.tenant') }}</flux:table.column>
                    <flux:table.column>{{ __('payments.property') }}</flux:table.column>
                    <flux:table.column>{{ __('payments.breakdown') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('payments.amount') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('payments.actions') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($payments as $payment)
                        <flux:table.row :key="$payment->id" :class="$payment->isVoid() ? 'opacity-60' : ''">
                            <flux:table.cell>
                                <a href="{{ route('payments.show', $payment) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $payment->payment_date->translatedFormat('d M Y') }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $payment->tenant->full_name }}</flux:table.cell>
                            <flux:table.cell>
                                {{ $payment->contract?->unit?->property?->name ?? $payment->unit?->property?->name ?? '—' }}
                                @if ($payment->contract?->unit)<span class="block text-xs text-zinc-500">{{ $payment->contract->unit->name }}</span>@endif
                            </flux:table.cell>
                            <flux:table.cell>
                                @if ($payment->components->isEmpty())
                                    <flux:badge size="sm" color="zinc">{{ __('payments.unclassified') }}</flux:badge>
                                @else
                                    <span class="flex flex-wrap gap-1">
                                        @foreach ($payment->components as $component)
                                            <flux:badge size="sm" color="zinc">{{ $component->kind->label() }}</flux:badge>
                                        @endforeach
                                    </span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$payment->amount" /></flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button :href="route('payments.show', $payment)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('payments.view')" />
                                    @if (! $payment->isVoid())
                                        <flux:button :href="route('payments.edit', $payment)" wire:navigate size="sm" variant="ghost" icon="pencil-square" :tooltip="__('payments.edit')" />
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif
</div>