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

                <div class="space-y-2 sm:col-span-2">
                    <div class="text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('utilities.units') }}</div>
                    <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('utilities.units_hint') }}</div>

                    <div class="space-y-3">
                        @forelse ($units->groupBy('property_id') as $propertyUnits)
                            <div class="rounded-lg border border-zinc-200 p-3 dark:border-white/10">
                                <div class="mb-2 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                    {{ $propertyUnits->first()->property->name }}
                                </div>

                                <div class="flex flex-wrap gap-x-6 gap-y-2">
                                    @foreach ($propertyUnits as $unit)
                                        <label class="flex cursor-pointer items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                                            <input
                                                type="checkbox"
                                                wire:model.live="unitIds"
                                                value="{{ $unit->id }}"
                                                class="size-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-800"
                                            />
                                            <span>{{ $unit->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <flux:text>{{ __('utilities.no_units_available') }}</flux:text>
                        @endforelse
                    </div>

                    @error('unitIds')
                        <flux:text class="text-sm text-red-500">{{ $message }}</flux:text>
                    @enderror
                </div>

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
