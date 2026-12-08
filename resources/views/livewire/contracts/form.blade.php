<div class="max-w-2xl space-y-6">
    <div>
        <flux:button :href="$contractId !== null ? route('contracts.show', $contractId) : route('contracts.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('common.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">
            {{ $contractId !== null ? __('contracts.edit') : __('contracts.create') }}
        </flux:heading>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:select wire:model.live="unit_id" :label="__('contracts.unit')" :disabled="$contractId !== null" required>
            <flux:select.option value="">{{ __('contracts.no_unit') }}</flux:select.option>
            @foreach ($units as $unit)
                <flux:select.option :value="$unit->id">
                    {{ $unit->property->name }} · {{ $unit->name }}
                    @if ($unit->status->value === 'inactive')
                        ({{ $unit->status->label() }})
                    @endif
                </flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model="tenant_id" :label="__('contracts.tenant')" :disabled="$contractId !== null" required>
            <flux:select.option value="">—</flux:select.option>
            @foreach ($tenants as $tenant)
                <flux:select.option :value="$tenant->id">{{ $tenant->full_name }} · {{ $tenant->phone }}</flux:select.option>
            @endforeach
        </flux:select>

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model.live="start_date" type="date" :label="__('contracts.start_date')" required />
            <flux:input wire:model.live="end_date" type="date" :label="__('contracts.end_date')" :description="__('contracts.end_date_hint')" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="monthly_rent" :label="__('contracts.monthly_rent')" inputmode="decimal" required />
            <flux:input wire:model="deposit" :label="__('contracts.deposit')" :description="__('contracts.deposit_hint')" inputmode="decimal" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="due_day" type="number" min="1" max="28" :label="__('contracts.due_day')" :description="__('contracts.due_day_hint')" required />

            <flux:select wire:model.live="status" :label="__('contracts.status')" :disabled="$contractId !== null" required>
                @foreach ($statuses as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        @if ($overlap)
            <flux:callout color="amber" icon="exclamation-triangle">
                <flux:callout.heading>{{ __('contracts.overlap_warning') }}</flux:callout.heading>

                <flux:checkbox wire:model="overlap_confirmed" :label="__('contracts.overlap_confirmed')" />
            </flux:callout>
        @endif

        <flux:textarea wire:model="notes" :label="__('contracts.notes')" rows="3" />

        <div class="flex items-center justify-end gap-2">
            <flux:button :href="$contractId !== null ? route('contracts.show', $contractId) : route('contracts.index')" wire:navigate variant="ghost">
                {{ __('common.cancel') }}
            </flux:button>

            <flux:button type="submit" variant="primary">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </form>
</div>
