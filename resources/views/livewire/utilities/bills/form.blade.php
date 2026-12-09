<div class="max-w-4xl space-y-6">
    <div>
        <flux:button :href="route('utility-bills.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('common.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">
            {{ $billId !== null ? __('utilities.edit_bill') : __('utilities.create_bill') }}
        </flux:heading>
        <flux:text class="mt-1">{{ __('utilities.bills_description') }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:card class="space-y-5 p-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <flux:select wire:model.live="type" :label="__('utilities.type')" required>
                    @foreach ($types as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="invoice_number" :label="__('utilities.invoice_number')" />

                <flux:select wire:model.live="propertyId" :label="__('utilities.property')">
                    <flux:select.option value="">{{ __('utilities.all_properties') }}</flux:select.option>
                    @foreach ($properties as $property)
                        <flux:select.option :value="(string) $property->id">{{ $property->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="unitId" :label="__('utilities.unit')">
                    <flux:select.option value="">{{ __('utilities.no_unit') }}</flux:select.option>
                    @foreach ($units as $unit)
                        <flux:select.option :value="(string) $unit->id">{{ $unit->property->name }} · {{ $unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="meterId" :label="__('utilities.meter')">
                    <flux:select.option value="">{{ __('utilities.no_meter') }}</flux:select.option>
                    @foreach ($meters as $meter)
                        <flux:select.option :value="(string) $meter->id">{{ $meter->identifier }} · {{ $meter->locationLabel() }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="consumption" :label="__('utilities.consumption_optional')" inputmode="decimal" />
            </div>
        </flux:card>

        <flux:card class="space-y-5 p-6">
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="period_start" type="date" :label="__('utilities.period_start')" />
                <flux:input wire:model="period_end" type="date" :label="__('utilities.period_end')" />
                <flux:input wire:model="issue_date" type="date" :label="__('utilities.issue_date')" />
                <flux:input wire:model="due_date" type="date" :label="__('utilities.due_date')" />
                <flux:input wire:model="amount" :label="__('utilities.amount')" :description="__('utilities.amount_unknown_hint')" inputmode="decimal" />
                <flux:input wire:model="fees" :label="__('utilities.fees')" inputmode="decimal" />
            </div>

            <flux:textarea wire:model="notes" :label="__('utilities.notes')" rows="3" />
        </flux:card>

        <div class="flex items-center justify-end gap-2">
            <flux:button :href="route('utility-bills.index')" wire:navigate variant="ghost">
                {{ __('common.cancel') }}
            </flux:button>

            <flux:button type="submit" variant="primary">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </form>
</div>
