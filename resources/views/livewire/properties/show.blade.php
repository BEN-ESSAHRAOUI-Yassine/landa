<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('properties.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('common.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $property->name }}</flux:heading>
                <flux:badge size="sm" color="zinc">{{ $property->type->label() }}</flux:badge>

                @if ($property->archived_at !== null)
                    <flux:badge size="sm" color="zinc" icon="archive-box">{{ __('properties.archived_badge') }}</flux:badge>
                @endif
            </div>

            <flux:text class="mt-1">{{ $property->address }}, {{ $property->city }}@if ($property->postal_code) · {{ $property->postal_code }}@endif</flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('properties.edit', $property)" wire:navigate icon="pencil-square">
                {{ __('common.edit') }}
            </flux:button>

            @if ($property->archived_at !== null)
                <flux:button wire:click="restore" wire:confirm="{{ __('properties.restore_confirm') }}" icon="arrow-uturn-left" variant="ghost">
                    {{ __('common.restore') }}
                </flux:button>
            @else
                <flux:button wire:click="archive" wire:confirm="{{ __('properties.archive_confirm') }}" icon="archive-box" variant="ghost">
                    {{ __('common.archive') }}
                </flux:button>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <flux:card class="p-4">
            <flux:text class="text-xs font-medium uppercase tracking-wide">{{ __('properties.summary_units') }}</flux:text>
            <flux:text class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">{{ $units->count() }}</flux:text>
        </flux:card>

        <flux:card class="p-4">
            <flux:text class="text-xs font-medium uppercase tracking-wide">{{ __('properties.summary_occupied') }}</flux:text>
            <flux:text class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">{{ $occupiedUnits }}</flux:text>
        </flux:card>

        <flux:card class="p-4">
            <flux:text class="text-xs font-medium uppercase tracking-wide">{{ __('properties.summary_vacant') }}</flux:text>
            <flux:text class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">{{ $vacantUnits }}</flux:text>
        </flux:card>

        <flux:card class="p-4">
            <flux:text class="text-xs font-medium uppercase tracking-wide">{{ __('properties.summary_monthly_rent') }}</flux:text>
            <flux:text class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">
                <x-money :centimes="$monthlyRentCentimes" />
            </flux:text>
        </flux:card>
    </div>

    <flux:card class="p-6">
        <flux:heading>{{ __('properties.details') }}</flux:heading>

        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('properties.address') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $property->address }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('properties.city') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $property->city }}@if ($property->postal_code) · {{ $property->postal_code }}@endif</dd>
            </div>

            @if ($property->description)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('properties.description') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $property->description }}</dd>
                </div>
            @endif

            @if ($property->notes)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('properties.notes') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $property->notes }}</dd>
                </div>
            @endif
        </dl>
    </flux:card>

    <div class="space-y-3">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="lg">{{ __('properties.units') }}</flux:heading>
                <flux:text class="mt-1">{{ __('properties.units_inactive_hint') }}</flux:text>
            </div>

            @if ($property->archived_at === null)
                <flux:button :href="route('units.create', $property)" wire:navigate icon="plus">
                    {{ __('properties.add_unit') }}
                </flux:button>
            @endif
        </div>

        @if ($units->isEmpty())
            <flux:card class="p-6">
                <flux:text>{{ __('properties.no_units') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('properties.unit_name') }}</flux:table.column>
                        <flux:table.column>{{ __('properties.unit_floor') }}</flux:table.column>
                        <flux:table.column>{{ __('properties.unit_rent') }}</flux:table.column>
                        <flux:table.column>{{ __('common.status') }}</flux:table.column>
                        <flux:table.column>{{ __('properties.unit_tenant') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('common.actions') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($units as $unit)
                            <flux:table.row :key="$unit->id">
                                <flux:table.cell>
                                    <a href="{{ route('units.edit', $unit) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                        {{ $unit->name }}
                                    </a>
                                    @if ($unit->description)
                                        <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $unit->description }}</span>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell>{{ $unit->floor ?: '—' }}</flux:table.cell>

                                <flux:table.cell>
                                    <x-money :centimes="$unit->monthly_rent_centimes" />
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$unit->status->color()">{{ $unit->status->label() }}</flux:badge>
                                </flux:table.cell>

                                <flux:table.cell>
                                    @if ($unit->currentContract?->tenant !== null)
                                        <a href="{{ route('tenants.show', $unit->currentContract->tenant) }}" wire:navigate class="text-sm text-zinc-900 hover:underline dark:text-white">
                                            {{ $unit->currentContract->tenant->full_name }}
                                        </a>
                                    @else
                                        <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('properties.unit_no_tenant') }}</span>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex items-center justify-end gap-1">
                                        <flux:button :href="route('units.edit', $unit)" wire:navigate size="sm" variant="ghost" icon="pencil-square" :tooltip="__('common.edit')" />

                                        @if ($unit->status->value === 'inactive')
                                            <flux:button wire:click="restoreUnit({{ $unit->id }})" wire:confirm="{{ __('units.restore_confirm') }}" size="sm" variant="ghost" icon="arrow-uturn-left" :tooltip="__('common.restore')" />
                                        @else
                                            <flux:button wire:click="archiveUnit({{ $unit->id }})" wire:confirm="{{ __('units.archive_confirm') }}" size="sm" variant="ghost" icon="archive-box" :tooltip="__('common.archive')" />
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

    <x-documents-panel
        :documents="$property->documents"
        :create-url="route('documents.create', ['property' => $property->id, 'category' => 'property_photo'])"
    />
</div>
