<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('bills.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">{{ __('bills.back') }}</flux:button>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $bill->title }}</flux:heading>
                @if ($bill->category !== null)<flux:badge size="sm" color="zinc">{{ $bill->category->name }}</flux:badge>@endif
                @if ($bill->category?->utility_type !== null)<flux:badge size="sm" color="blue">{{ $bill->category->utility_type->label() }}</flux:badge>@endif
                <flux:badge size="sm" color="sky">{{ $bill->billingPeriodLabel() }}</flux:badge>
                @if ($bill->isArchived())<flux:badge size="sm" color="zinc">{{ __('bills.archived') }}</flux:badge>@endif
                @if ($bill->paid_before_ownership)<flux:badge size="sm" color="amber">{{ __('bills.paid_before_ownership_short') }}</flux:badge>@endif
                @if ($bill->excluded_from_reports)<flux:badge size="sm" color="zinc">{{ __('bills.excluded_short') }}</flux:badge>@endif
                @if ($bill->paid_to_supplier)<flux:badge size="sm" color="green">{{ __('bills.paid_to_supplier') }}</flux:badge>@endif
            </div>
            <flux:text class="mt-1">
                {{ $bill->unit?->property?->name ?? $bill->property?->name ?? '—' }}
                @if ($bill->unit !== null) · {{ $bill->unit->name }} @endif
                @if ($bill->supplier) · {{ $bill->supplier }} @endif
            </flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('bills.edit', $bill)" wire:navigate icon="pencil-square">{{ __('bills.edit') }}</flux:button>
            @if ($bill->isArchived())
                <flux:button wire:click="restore" variant="ghost" icon="arrow-uturn-left">{{ __('bills.restore') }}</flux:button>
            @else
                <flux:button wire:click="archive" wire:confirm="{{ __('bills.archive_confirm') }}" variant="ghost" icon="archive-box">{{ __('bills.archive') }}</flux:button>
            @endif
        </div>
    </div>

    @if (! $bill->countsInCalculations())
        <flux:callout color="amber" icon="exclamation-triangle" :heading="__('bills.not_counted_heading')" :text="__('bills.not_counted_hint')" />
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('bills.amount') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$bill->amount" /></flux:heading>
        </flux:card>
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('bills.allocated') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$bill->allocations->sum('amount')" /></flux:heading>
        </flux:card>
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('bills.unallocated') }}</flux:text>
            <flux:heading size="lg" class="mt-1">
                <x-money :centimes="$bill->amount !== null ? max(0, $bill->amount - $bill->allocations->sum('amount')) : null" />
            </flux:heading>
        </flux:card>
    </div>

    <flux:card class="p-6">
        <flux:heading>{{ __('bills.details') }}</flux:heading>
        <dl class="mt-4 grid gap-4 sm:grid-cols-3">
            <div><dt class="text-xs uppercase text-zinc-500">{{ __('bills.billing_period') }}</dt><dd class="mt-1 text-sm">{{ $bill->billingPeriodLabel() }}</dd></div>
            <div><dt class="text-xs uppercase text-zinc-500">{{ __('bills.issue_date') }}</dt><dd class="mt-1 text-sm">{{ $bill->issue_date?->translatedFormat('d M Y') ?? '—' }}</dd></div>
            <div><dt class="text-xs uppercase text-zinc-500">{{ __('bills.due_date') }}</dt><dd class="mt-1 text-sm">{{ $bill->due_date?->translatedFormat('d M Y') ?? '—' }}</dd></div>
            <div><dt class="text-xs uppercase text-zinc-500">{{ __('bills.meter') }}</dt><dd class="mt-1 text-sm">{{ $bill->meter?->identifier ?? '—' }}</dd></div>
            <div><dt class="text-xs uppercase text-zinc-500">{{ __('bills.supplier_payment_date') }}</dt><dd class="mt-1 text-sm">{{ $bill->supplier_payment_date?->translatedFormat('d M Y') ?? '—' }}</dd></div>
            <div><dt class="text-xs uppercase text-zinc-500">{{ __('bills.supplier_payment_method') }}</dt><dd class="mt-1 text-sm">{{ $bill->supplier_payment_method ?? '—' }}</dd></div>
            @if ($bill->supplier_reference)<div class="sm:col-span-3"><dt class="text-xs uppercase text-zinc-500">{{ __('bills.supplier_reference') }}</dt><dd class="mt-1 text-sm">{{ $bill->supplier_reference }}</dd></div>@endif
            @if ($bill->notes)<div class="sm:col-span-3"><dt class="text-xs uppercase text-zinc-500">{{ __('bills.notes') }}</dt><dd class="mt-1 whitespace-pre-line text-sm">{{ $bill->notes }}</dd></div>@endif
        </dl>
    </flux:card>

    <flux:card class="space-y-4 p-6">
        <flux:heading>{{ __('bills.allocations') }}</flux:heading>
        <flux:text>{{ __('bills.allocations_hint') }}</flux:text>

        @if ($allocateBlocked)
            <flux:callout color="zinc" icon="lock-closed" :heading="__('bills.allocation_blocked')" :text="__('bills.allocation_blocked_hint')" />
        @else
            @error('allocationRows')<flux:text class="text-sm text-rose-600">{{ $message }}</flux:text>@enderror
            @error('allocations')<flux:text class="text-sm text-rose-600">{{ $message }}</flux:text>@enderror

            @foreach ($allocationRows as $index => $row)
                <div wire:key="allocation-{{ $index }}" class="space-y-2">
                    <div class="grid gap-3 sm:grid-cols-12">
                        <flux:select wire:model.live="allocationRows.{{ $index }}.tenant_id" :label="__('bills.tenant')" class="sm:col-span-5">
                            <flux:select.option value="">{{ __('bills.choose_tenant') }}</flux:select.option>
                            @foreach ($tenants as $tenant)
                                <flux:select.option :value="(string) $tenant->id">{{ $tenant->full_name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="allocationRows.{{ $index }}.amount" :label="__('bills.share')" inputmode="decimal" class="sm:col-span-4" />
                        <div class="flex items-end gap-2 sm:col-span-3">
                            <flux:button type="button" wire:click="removeAllocationRow({{ $index }})" icon="trash" variant="ghost" size="sm" />
                        </div>
                    </div>

                    @if (isset($utilityWarnings[$index]))
                        <flux:callout color="amber" icon="information-circle" :text="$utilityWarnings[$index]" />
                    @endif
                </div>
            @endforeach

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" wire:click="addAllocationRow" icon="plus" variant="ghost">{{ __('bills.add_row') }}</flux:button>
                <flux:button type="button" wire:click="allocateEqual" icon="calculator" variant="ghost">{{ __('bills.split_equally') }}</flux:button>
                <flux:button type="button" wire:click="allocate" icon="check" variant="primary">{{ __('bills.confirm_allocation') }}</flux:button>
            </div>
        @endif
    </flux:card>

    <flux:card class="p-0">
        <div class="p-6 pb-0"><flux:heading>{{ __('bills.tenant_shares') }}</flux:heading></div>
        @if ($bill->allocations->isEmpty())
            <flux:text class="p-6">{{ __('bills.no_allocations') }}</flux:text>
        @else
            <flux:table class="mt-3">
                <flux:table.columns>
                    <flux:table.column>{{ __('bills.tenant') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.method') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.share') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.paid') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.balance') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.actions') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($bill->allocations as $allocation)
                        @php($paid = $allocation->paidAmount())
                        <flux:table.row :key="$allocation->id">
                            <flux:table.cell>{{ $allocation->tenant->full_name }}</flux:table.cell>
                            <flux:table.cell>{{ $allocation->method->label() }}</flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$allocation->amount" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$paid" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$allocation->balance()" /></flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$allocation->resolveStatus($paid)->color()">{{ $allocation->resolveStatus($paid)->label() }}</flux:badge></flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button wire:click="startPaying({{ $allocation->id }})" size="sm" variant="ghost" icon="banknotes" :tooltip="__('bills.record_payment')" />
                                    <flux:button wire:click="deleteAllocation({{ $allocation->id }})" wire:confirm="{{ __('bills.delete_allocation_confirm') }}" size="sm" variant="ghost" icon="trash" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </flux:card>

    @if ($payingAllocationId !== null)
        <flux:card class="space-y-4 p-6">
            <flux:heading>{{ __('bills.record_payment') }}</flux:heading>
            <form wire:submit="recordAllocationPayment" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-4">
                    <flux:input wire:model="payment_amount" :label="__('payments.amount_received')" inputmode="decimal" required />
                    <flux:input wire:model="payment_date" type="date" :label="__('payments.payment_date')" required />
                    <flux:select wire:model="payment_method" :label="__('payments.payment_method')">
                        @foreach ($paymentMethods as $value => $label)
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="payment_reference" :label="__('payments.reference')" />
                </div>
                <div class="flex justify-end gap-2">
                    <flux:button type="button" wire:click="cancelPaying" variant="ghost">{{ __('bills.cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('bills.save_payment') }}</flux:button>
                </div>
            </form>
        </flux:card>
    @endif
</div>
