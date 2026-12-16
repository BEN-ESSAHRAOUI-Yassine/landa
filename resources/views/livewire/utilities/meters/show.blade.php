<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route($meter->utility_type->value.'.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('common.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $meter->identifier }}</flux:heading>
                <flux:badge size="sm" color="blue" :icon="$meter->utility_type->icon()">{{ $meter->utility_type->label() }}</flux:badge>
                <flux:badge size="sm" :color="$meter->status->color()">{{ $meter->status->label() }}</flux:badge>
            </div>

            <flux:text class="mt-1">{{ $meter->locationLabel() }}</flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route($meter->utility_type->value.'.meters.edit', $meter)" wire:navigate icon="pencil-square">
                {{ __('utilities.edit') }}
            </flux:button>

            <flux:button
                :href="route('bills.create', ['meter' => $meter->id])"
                wire:navigate
                icon="document-plus"
            >
                {{ __('utilities.create_bill') }}
            </flux:button>

            <flux:button wire:click="toggleStatus" wire:confirm="{{ $meter->isActive() ? __('utilities.deactivate_meter') : __('utilities.activate_meter') }}" variant="ghost" icon="power">
                {{ $meter->isActive() ? __('utilities.deactivate_meter') : __('utilities.activate_meter') }}
            </flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.billed_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$totalBilled" /></flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.paid_to_supplier_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1 text-emerald-700 dark:text-emerald-300"><x-money :centimes="$paidToSupplier" /></flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.pending_supplier_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1 text-rose-700 dark:text-rose-300"><x-money :centimes="max(0, $totalBilled - $paidToSupplier)" /></flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.allocated_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$totalAllocated" /></flux:heading>
        </flux:card>
    </div>

    <flux:card class="space-y-4 p-6">
        <div>
            <flux:heading>{{ __('utilities.bills_by_period') }}</flux:heading>
            <flux:text class="mt-1">{{ __('utilities.bills_by_period_hint') }}</flux:text>
        </div>

        @if ($series === [])
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('utilities.no_bills') }}</flux:text>
        @else
            <x-bar-chart :series="array_map(fn (array $point): array => ['label' => $point['label'], 'value' => $point['amount']], $series)" format="money" color="sky" />
        @endif
    </flux:card>

    <flux:card class="p-0">
        <div class="p-6 pb-0">
            <flux:heading>{{ __('utilities.bills') }}</flux:heading>
        </div>

        @if ($bills->isEmpty())
            <flux:text class="p-6">{{ __('utilities.no_bills') }}</flux:text>
        @else
            <flux:table class="mt-3">
                <flux:table.columns>
                    <flux:table.column>{{ __('bills.billing_period') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.title_label') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.category') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.amount') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.allocated') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.status') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($bills as $bill)
                        <flux:table.row :key="$bill->id">
                            <flux:table.cell>
                                <a href="{{ route('bills.show', $bill) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $bill->billingPeriodLabel() }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $bill->title }}</flux:table.cell>
                            <flux:table.cell>{{ $bill->category?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$bill->amount" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$bill->allocations->sum('amount')" /></flux:table.cell>
                            <flux:table.cell>
                                @if ($bill->paid_to_supplier)
                                    <flux:badge size="sm" color="green">{{ __('bills.paid_to_supplier') }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="zinc">{{ __('utilities.not_paid_to_supplier') }}</flux:badge>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </flux:card>

    @if ($meter->notes)
        <flux:card class="p-6">
            <flux:heading>{{ __('utilities.notes') }}</flux:heading>
            <flux:text class="mt-2 whitespace-pre-line">{{ $meter->notes }}</flux:text>
        </flux:card>
    @endif
</div>
