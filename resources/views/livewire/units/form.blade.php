<div class="max-w-2xl space-y-6">
    <div>
        <flux:button :href="route('properties.show', $property)" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('common.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">
            {{ $unitId !== null ? __('units.edit') : __('units.create') }}
        </flux:heading>
        <flux:text class="mt-1">{{ $property->name }} · {{ $property->city }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:input wire:model="name" :label="__('units.name')" required />

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="floor" :label="__('units.floor')" />
            <flux:input wire:model="monthly_rent" :label="__('units.monthly_rent')" :description="__('units.rent_hint')" inputmode="decimal" />
        </div>

        <flux:textarea wire:model="description" :label="__('units.description')" rows="3" />
        <flux:textarea wire:model="notes" :label="__('units.notes')" rows="3" />

        <div class="flex items-center justify-end gap-2">
            <flux:button :href="route('properties.show', $property)" wire:navigate variant="ghost">
                {{ __('common.cancel') }}
            </flux:button>

            <flux:button type="submit" variant="primary">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </form>
</div>
