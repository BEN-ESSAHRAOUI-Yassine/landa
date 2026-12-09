<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('utilities.meters_title', ['type' => $utilityType->label()]) }}</flux:heading>
            <flux:text class="mt-1">{{ __('utilities.meters_description') }}</flux:text>
        </div>

        <flux:button :href="route($utilityType->value.'.meters.create')" wire:navigate icon="plus" variant="primary">
            {{ __('utilities.new_meter') }}
        </flux:button>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('utilities.search_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="status" class="sm:max-w-48" aria-label="{{ __('utilities.status') }}">
            <flux:select.option value="">{{ __('utilities.all_statuses') }}</flux:select.option>
            @foreach ($statuses as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="property" class="sm:max-w-56" aria-label="{{ __('utilities.property') }}">
            <flux:select.option value="">{{ __('utilities.all_properties') }}</flux:select.option>
            @foreach ($properties as $option)
                <flux:select.option :value="(string) $option->id">{{ $option->name }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($search !== '' || $status !== '' || $property !== '')
            <flux:button wire:click="clearFilters" icon="x-mark" variant="ghost">
                {{ __('common.reset') }}
            </flux:button>
        @endif
    </div>

    @if ($meters->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    @if ($utilityType->value === 'electricity')
                        <flux:icon.bolt class="size-6" />
                    @else
                        <flux:icon.beaker class="size-6" />
                    @endif
                </div>

                <div>
                    <flux:heading>{{ $search !== '' || $status !== '' || $property !== '' ? __('utilities.no_results') : __('utilities.no_meters') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('utilities.no_meters_description') }}</flux:text>
                </div>

                @if ($search === '' && $status === '' && $property === '')
                    <flux:button :href="route($utilityType->value.'.meters.create')" wire:navigate icon="plus" variant="primary">
                        {{ __('utilities.new_meter') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$meters">
                <flux:table.columns>
                    <flux:table.column>{{ __('utilities.identifier') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.location') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.latest_reading') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.readings') }}</flux:table.column>
                    <flux:table.column>{{ __('utilities.status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('utilities.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($meters as $meter)
                        @php($latest = $meter->latestReading())

                        <flux:table.row :key="$meter->id">
                            <flux:table.cell>
                                <a href="{{ route($utilityType->value.'.meters.show', $meter) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $meter->identifier }}
                                </a>

                                @if ($meter->description)
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $meter->description }}</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>{{ $meter->locationLabel() }}</flux:table.cell>

                            <flux:table.cell>
                                @if ($latest !== null)
                                    <span class="font-medium text-zinc-900 dark:text-white">
                                        {{ \App\Support\Quantity::format($latest->reading_value) }} {{ $utilityType->unit() }}
                                    </span>
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $latest->reading_date->translatedFormat('d M Y') }}
                                    </span>
                                @else
                                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('utilities.never_read') }}</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>{{ $meter->readings()->count() }}</flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" :color="$meter->status->color()">{{ $meter->status->label() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <flux:button :href="route($utilityType->value.'.meters.show', $meter)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('utilities.view')" />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif
</div>
