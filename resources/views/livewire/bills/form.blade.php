<div class="max-w-4xl space-y-6">
    <div>
        <flux:button :href="$billId !== null ? route('bills.show', $billId) : route('bills.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">{{ __('bills.back') }}</flux:button>
        <flux:heading size="xl" class="mt-3">{{ $billId !== null ? __('bills.edit_bill') : __('bills.new_bill') }}</flux:heading>
        <flux:text class="mt-1">{{ __('bills.form_hint') }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:card class="space-y-5 p-6">
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="title" :label="__('bills.title_label')" required class="sm:col-span-2" />
                <flux:select wire:model="categoryId" :label="__('bills.category')">
                    <flux:select.option value="">{{ __('bills.no_category') }}</flux:select.option>
                    @foreach ($categories as $category)
                        <flux:select.option :value="(string) $category->id">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:select wire:model.live="propertyId" :label="__('bills.property')">
                    <flux:select.option value="">{{ __('bills.no_property') }}</flux:select.option>
                    @foreach ($properties as $property)
                        <flux:select.option :value="(string) $property->id">{{ $property->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="unitId" :label="__('bills.unit')">
                    <flux:select.option value="">{{ __('bills.no_unit') }}</flux:select.option>
                    @foreach ($units as $unit)
                        <flux:select.option :value="(string) $unit->id">{{ $unit->property->name }} · {{ $unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="supplier" :label="__('bills.supplier')" />
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <flux:input wire:model="amount" :label="__('bills.amount')" :description="__('bills.amount_hint')" inputmode="decimal" />
                <flux:input wire:model="issue_date" type="date" :label="__('bills.issue_date')" />
                <flux:input wire:model="due_date" type="date" :label="__('bills.due_date')" />
                <flux:input wire:model="unit_of_measure" :label="__('bills.unit_of_measure')" />
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <flux:input wire:model="period_start" type="date" :label="__('bills.period_start')" />
                <flux:input wire:model="period_end" type="date" :label="__('bills.period_end')" />
                <flux:input wire:model="consumption" :label="__('bills.consumption')" inputmode="decimal" />
                <flux:select wire:model="utility_meter_id" :label="__('bills.meter')">
                    <flux:select.option value="">{{ __('bills.no_meter') }}</flux:select.option>
                    @foreach ($meters as $meter)
                        <flux:select.option :value="(string) $meter->id">{{ $meter->identifier }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:checkbox wire:model.live="paid_to_supplier" :label="__('bills.paid_to_supplier')" />

            @if ($paid_to_supplier)
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="supplier_payment_date" type="date" :label="__('bills.supplier_payment_date')" />
                    <flux:input wire:model="supplier_payment_method" :label="__('bills.supplier_payment_method')" />
                    <flux:input wire:model="supplier_reference" :label="__('bills.supplier_reference')" />
                </div>
            @endif

            <flux:textarea wire:model="notes" :label="__('bills.notes')" rows="3" />
        </flux:card>

        <div class="flex justify-end gap-2">
            <flux:button :href="$billId !== null ? route('bills.show', $billId) : route('bills.index')" wire:navigate variant="ghost">{{ __('bills.cancel') }}</flux:button>
            <flux:button type="submit" variant="primary">{{ __('bills.save') }}</flux:button>
        </div>
    </form>
</div>