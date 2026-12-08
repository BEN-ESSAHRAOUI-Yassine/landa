<div class="max-w-2xl space-y-6">
    <div>
        <flux:button :href="route('tenants.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('common.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">
            {{ $tenant !== null ? __('tenants.edit') : __('tenants.create') }}
        </flux:heading>
        <flux:text class="mt-1">{{ __('tenants.privacy_hint') }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:input wire:model="full_name" :label="__('tenants.full_name')" required />

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="phone" :label="__('tenants.phone')" type="tel" required />
            <flux:input wire:model="email" :label="__('tenants.email')" type="email" />
        </div>

        <flux:input wire:model="national_id" :label="__('tenants.national_id')" />
        <flux:input wire:model="contact_address" :label="__('tenants.contact_address')" />
        <flux:textarea wire:model="notes" :label="__('tenants.notes')" rows="3" />

        <div class="flex items-center justify-end gap-2">
            <flux:button :href="$tenant !== null ? route('tenants.show', $tenant) : route('tenants.index')" wire:navigate variant="ghost">
                {{ __('common.cancel') }}
            </flux:button>

            <flux:button type="submit" variant="primary">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </form>
</div>
