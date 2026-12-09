<div class="max-w-3xl space-y-6">
    <div>
        <flux:button :href="route($utilityType->value.'.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('common.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">
            {{ $meterId !== null ? __('utilities.edit_meter') : __('utilities.create_meter') }}
        </flux:heading>
        <flux:text class="mt-1">{{ $utilityType->label() }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:card class="space-y-5 p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="identifier" :label="__('utilities.identifier')" :description="__('utilities.identifier_hint')" required />

                <flux:select wire:model.live="status" :label="__('utilities.status')" required>
                    @foreach ($statuses as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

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

                <flux:input wire:model="installed_on" type="date" :label="__('utilities.installed_on')" />
                <flux:input wire:model="description" :label="__('utilities.description')" />
            </div>

            <flux:textarea wire:model="notes" :label="__('utilities.notes')" rows="3" />
        </flux:card>

        <div class="flex items-center justify-end gap-2">
            <flux:button :href="route($utilityType->value.'.index')" wire:navigate variant="ghost">
                {{ __('common.cancel') }}
            </flux:button>

            <flux:button type="submit" variant="primary">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </form>
</div>
