<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('contracts.title') }}</flux:heading>
            <flux:text class="mt-1">{{ $contracts->total() }} {{ __('contracts.title') }}</flux:text>
        </div>

        <flux:button :href="route('contracts.create')" wire:navigate icon="plus" variant="primary">
            {{ __('contracts.create') }}
        </flux:button>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('contracts.search_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="status" class="sm:max-w-48" aria-label="{{ __('common.status') }}">
            <flux:select.option value="">{{ __('contracts.all_statuses') }}</flux:select.option>
            @foreach ($statuses as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    @if ($contracts->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.document-text class="size-6" />
                </div>

                <div>
                    <flux:heading>{{ $search !== '' || $status !== '' ? __('contracts.no_results') : __('contracts.empty') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('contracts.empty_description') }}</flux:text>
                </div>

                @if ($search === '' && $status === '')
                    <flux:button :href="route('contracts.create')" wire:navigate icon="plus" variant="primary">
                        {{ __('contracts.create') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$contracts">
                <flux:table.columns>
                    <flux:table.column>{{ __('contracts.unit') }}</flux:table.column>
                    <flux:table.column>{{ __('contracts.tenant') }}</flux:table.column>
                    <flux:table.column>{{ __('contracts.period') }}</flux:table.column>
                    <flux:table.column>{{ __('contracts.monthly_rent') }}</flux:table.column>
                    <flux:table.column>{{ __('common.status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('common.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($contracts as $contract)
                        <flux:table.row :key="$contract->id">
                            <flux:table.cell>
                                <a href="{{ route('contracts.show', $contract) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $contract->unit->name }}
                                </a>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $contract->unit->property->name }}</span>
                            </flux:table.cell>

                            <flux:table.cell>
                                <a href="{{ route('tenants.show', $contract->tenant) }}" wire:navigate class="text-sm text-zinc-900 hover:underline dark:text-white">
                                    {{ $contract->tenant->full_name }}
                                </a>
                            </flux:table.cell>

                            <flux:table.cell>
                                <span class="text-sm">{{ $contract->start_date->translatedFormat('d M Y') }}</span>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                                    → {{ $contract->end_date?->translatedFormat('d M Y') ?? __('contracts.open_ended') }}
                                </span>
                            </flux:table.cell>

                            <flux:table.cell>
                                <x-money :centimes="$contract->monthly_rent_centimes" />
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" :color="$contract->status->color()">{{ $contract->status->label() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button :href="route('contracts.show', $contract)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('common.view')" />

                                    @if (in_array($contract->status->value, ['draft', 'active'], true))
                                        <flux:button :href="route('contracts.edit', $contract)" wire:navigate size="sm" variant="ghost" icon="pencil-square" :tooltip="__('common.edit')" />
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
