<div class="max-w-2xl space-y-6">
    <div>
        <flux:button :href="route('properties.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('common.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">
            {{ $property !== null ? __('properties.edit') : __('properties.create') }}
        </flux:heading>
        <flux:text class="mt-1">{{ __('common.required_fields') }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:input wire:model="name" :label="__('properties.name')" required />

        <flux:select wire:model="type" :label="__('properties.type')" required>
            @foreach ($types as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model="address" :label="__('properties.address')" required />

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="city" :label="__('properties.city')" required />
            <flux:input wire:model="postal_code" :label="__('properties.postal_code')" />
        </div>

        <flux:textarea wire:model="description" :label="__('properties.description')" rows="4" />
        <flux:textarea wire:model="notes" :label="__('properties.notes')" rows="3" />

        <div class="flex items-center justify-end gap-2">
            <flux:button :href="$property !== null ? route('properties.show', $property) : route('properties.index')" wire:navigate variant="ghost">
                {{ __('common.cancel') }}
            </flux:button>

            <flux:button type="submit" variant="primary">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </form>
</div>
