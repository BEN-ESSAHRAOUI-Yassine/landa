<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('properties.title') }}</flux:heading>
            <flux:text class="mt-1">{{ trans_choice('properties.units_count', $properties->total(), ['count' => $properties->total()]) }}</flux:text>
        </div>

        <flux:button :href="route('properties.create')" wire:navigate icon="plus" variant="primary">
            {{ __('properties.create') }}
        </flux:button>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('properties.search_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="type" class="sm:max-w-48" aria-label="{{ __('properties.type') }}">
            <flux:select.option value="">{{ __('properties.all_types') }}</flux:select.option>
            @foreach ($types as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="status" class="sm:max-w-48" aria-label="{{ __('common.status') }}">
            <flux:select.option value="active">{{ __('common.active') }}</flux:select.option>
            <flux:select.option value="archived">{{ __('common.archived') }}</flux:select.option>
            <flux:select.option value="all">{{ __('common.all') }}</flux:select.option>
        </flux:select>
    </div>

    @if ($properties->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.building-office-2 class="size-6" />
                </div>

                <div>
                    <flux:heading>{{ $search !== '' || $type !== '' ? __('properties.no_results') : __('properties.empty') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('properties.empty_description') }}</flux:text>
                </div>

                @if ($search === '' && $type === '')
                    <flux:button :href="route('properties.create')" wire:navigate icon="plus" variant="primary">
                        {{ __('properties.create') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$properties">
                <flux:table.columns>
                    <flux:table.column>{{ __('properties.name') }}</flux:table.column>
                    <flux:table.column>{{ __('properties.type') }}</flux:table.column>
                    <flux:table.column>{{ __('properties.city') }}</flux:table.column>
                    <flux:table.column>{{ __('properties.units') }}</flux:table.column>
                    <flux:table.column>{{ __('common.status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('common.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($properties as $property)
                        <flux:table.row :key="$property->id">
                            <flux:table.cell>
                                <div class="flex flex-col">
                                    <a href="{{ route('properties.show', $property) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                        {{ $property->name }}
                                    </a>
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $property->address }}</span>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>{{ $property->type->label() }}</flux:table.cell>
                            <flux:table.cell>{{ $property->city }}</flux:table.cell>

                            <flux:table.cell>
                                <span class="text-sm">{{ trans_choice('properties.units_count', $property->units_count, ['count' => $property->units_count]) }}</span>
                                @if ($property->occupied_units_count > 0)
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $property->occupied_units_count }} {{ __('enums.unit_statuses.occupied') }}</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($property->archived_at !== null)
                                    <flux:badge size="sm" color="zinc">{{ __('properties.archived_badge') }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="green">{{ __('common.active') }}</flux:badge>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button :href="route('properties.show', $property)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('common.view')" />

                                    <flux:button :href="route('properties.edit', $property)" wire:navigate size="sm" variant="ghost" icon="pencil-square" :tooltip="__('common.edit')" />

                                    @if ($property->archived_at !== null)
                                        <flux:button wire:click="restore({{ $property->id }})" wire:confirm="{{ __('properties.restore_confirm') }}" size="sm" variant="ghost" icon="arrow-uturn-left" :tooltip="__('common.restore')" />
                                    @else
                                        <flux:button wire:click="archive({{ $property->id }})" wire:confirm="{{ __('properties.archive_confirm') }}" size="sm" variant="ghost" icon="archive-box" :tooltip="__('common.archive')" />
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif
</div>
