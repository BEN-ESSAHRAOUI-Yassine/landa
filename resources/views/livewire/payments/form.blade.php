<div class="max-w-4xl space-y-6">
    <div>
        <flux:button :href="$paymentId !== null ? route('payments.show', $paymentId) : route('payments.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('payments.back') }}
        </flux:button>
        <flux:heading size="xl" class="mt-3">{{ $paymentId !== null ? __('payments.edit_payment') : __('payments.new_payment') }}</flux:heading>
        <flux:text class="mt-1">{{ __('payments.form_hint') }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:card class="space-y-5 p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="tenantId" :label="__('payments.tenant')" required>
                    <flux:select.option value="">{{ __('payments.choose_tenant') }}</flux:select.option>
                    @foreach ($tenants as $tenant)
                        <flux:select.option :value="(string) $tenant->id">{{ $tenant->full_name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="contractId" :label="__('payments.contract')">
                    <flux:select.option value="">{{ __('payments.no_contract') }}</flux:select.option>
                    @foreach ($contracts as $contract)
                        <flux:select.option :value="(string) $contract->id">{{ $contract->unit->property->name }} · {{ $contract->unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="amount" :label="__('payments.amount_received')" inputmode="decimal" required />
                <flux:input wire:model="payment_date" type="date" :label="__('payments.payment_date')" required />
                <flux:select wire:model="payment_method" :label="__('payments.payment_method')" required>
                    @foreach ($methods as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="reference" :label="__('payments.reference')" />
                <flux:input wire:model="notes" :label="__('payments.notes')" />
            </div>
        </flux:card>

        <flux:card class="space-y-4 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <flux:heading>{{ __('payments.breakdown') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('payments.breakdown_hint') }}</flux:text>
                </div>
                <flux:button type="button" wire:click="addComponent" icon="plus" variant="ghost">{{ __('payments.add_component') }}</flux:button>
            </div>

            @error('components')<flux:text class="text-sm text-rose-600">{{ $message }}</flux:text>@enderror

            @foreach ($components as $index => $component)
                <div class="grid gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700 sm:grid-cols-12" wire:key="component-{{ $index }}">
                    <flux:input wire:model="components.{{ $index }}.label" :label="__('payments.component_label')" class="sm:col-span-3" />
                    <flux:select wire:model="components.{{ $index }}.kind" :label="__('payments.component_kind')" class="sm:col-span-2">
                        @foreach ($kinds as $value => $label)
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="components.{{ $index }}.amount" :label="__('payments.component_amount')" inputmode="decimal" class="sm:col-span-2" />
                    <flux:select wire:model="components.{{ $index }}.bill_allocation_id" :label="__('payments.allocation')" class="sm:col-span-3">
                        <flux:select.option value="">{{ __('payments.no_allocation') }}</flux:select.option>
                        @foreach ($allocations as $allocation)
                            <flux:select.option :value="(string) $allocation->id">{{ $allocation->bill->title }} · {{ \App\Support\Money::fromCentimes($allocation->balance())->format() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div class="flex items-end gap-2 sm:col-span-2">
                        <flux:checkbox wire:model="components.{{ $index }}.included_in_total" :label="__('payments.included')" />
                        <flux:button type="button" wire:click="removeComponent({{ $index }})" icon="trash" variant="ghost" size="sm" />
                    </div>
                </div>
            @endforeach
        </flux:card>

        <div class="flex justify-end gap-2">
            <flux:button :href="$paymentId !== null ? route('payments.show', $paymentId) : route('payments.index')" wire:navigate variant="ghost">{{ __('payments.cancel') }}</flux:button>
            <flux:button type="submit" variant="primary">{{ __('payments.save') }}</flux:button>
        </div>
    </form>
</div>