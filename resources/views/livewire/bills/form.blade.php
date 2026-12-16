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
                <flux:select wire:model.live="categoryId" :label="__('bills.category')">
                    <flux:select.option value="">{{ __('bills.no_category') }}</flux:select.option>
                    @foreach ($categories as $category)
                        <flux:select.option :value="(string) $category->id">
                            {{ $category->name }}{{ $category->utility_type !== null ? ' · '.$category->utility_type->label() : '' }}
                        </flux:select.option>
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
                <flux:input wire:model="billing_period" :label="__('bills.billing_period')" :description="__('bills.billing_period_hint')" placeholder="09-2026" required />
                <flux:input wire:model="issue_date" type="date" :label="__('bills.issue_date')" />
                <flux:input wire:model="due_date" type="date" :label="__('bills.due_date')" />
            </div>

            @error('billing_period')
                <flux:text class="text-sm text-rose-600">{{ $message }}</flux:text>
            @enderror

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="utility_meter_id" :label="__('bills.meter')">
                    <flux:select.option value="">{{ __('bills.no_meter') }}</flux:select.option>
                    @foreach ($meters as $meter)
                        <flux:select.option :value="(string) $meter->id">{{ $meter->identifier }} · {{ $meter->utility_type->label() }}</flux:select.option>
                    @endforeach
                </flux:select>

                @if ($utilityType !== null)
                    <div class="flex items-end">
                        <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('bills.meter_filtered_by', ['type' => $utilityType->label()]) }}
                        </flux:text>
                    </div>
                @endif
            </div>
        </flux:card>

        <flux:card class="space-y-4 p-6">
            <flux:heading>{{ __('bills.statuses') }}</flux:heading>

            <flux:checkbox wire:model.live="paid_to_supplier" :label="__('bills.paid_to_supplier')" :description="__('bills.paid_to_supplier_hint')" :disabled="$paid_before_ownership" />

            @if ($paid_to_supplier && ! $paid_before_ownership)
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="supplier_payment_date" type="date" :label="__('bills.supplier_payment_date')" />
                    <flux:input wire:model="supplier_payment_method" :label="__('bills.supplier_payment_method')" />
                    <flux:input wire:model="supplier_reference" :label="__('bills.supplier_reference')" />
                </div>
            @endif

            <flux:separator />

            <flux:checkbox wire:model.live="paid_before_ownership" :label="__('bills.paid_before_ownership')" :description="__('bills.paid_before_ownership_hint')" />
            <flux:checkbox wire:model="excluded_from_reports" :label="__('bills.excluded_from_reports')" :description="__('bills.excluded_from_reports_hint')" />

            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('bills.excluded_hint') }}</flux:text>
        </flux:card>

        <flux:card class="space-y-4 p-6">
            <flux:textarea wire:model="notes" :label="__('bills.notes')" rows="3" />
        </flux:card>

        <div class="flex justify-end gap-2">
            <flux:button :href="$billId !== null ? route('bills.show', $billId) : route('bills.index')" wire:navigate variant="ghost">{{ __('bills.cancel') }}</flux:button>
            <flux:button type="submit" variant="primary">{{ __('bills.save') }}</flux:button>
        </div>
    </form>
</div>
