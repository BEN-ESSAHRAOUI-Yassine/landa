<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('tenants.title') }}</flux:heading>
            <flux:text class="mt-1">{{ $tenants->total() }} {{ __('tenants.title') }}</flux:text>
        </div>

        <flux:button :href="route('tenants.create')" wire:navigate icon="plus" variant="primary">
            {{ __('tenants.create') }}
        </flux:button>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('tenants.search_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="status" class="sm:max-w-48" aria-label="{{ __('common.status') }}">
            <flux:select.option value="active">{{ __('common.active') }}</flux:select.option>
            <flux:select.option value="archived">{{ __('common.archived') }}</flux:select.option>
            <flux:select.option value="all">{{ __('common.all') }}</flux:select.option>
        </flux:select>
    </div>

    @if ($tenants->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.users class="size-6" />
                </div>

                <div>
                    <flux:heading>{{ $search !== '' ? __('tenants.no_results') : __('tenants.empty') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('tenants.empty_description') }}</flux:text>
                </div>

                @if ($search === '')
                    <flux:button :href="route('tenants.create')" wire:navigate icon="plus" variant="primary">
                        {{ __('tenants.create') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$tenants">
                <flux:table.columns>
                    <flux:table.column>{{ __('tenants.full_name') }}</flux:table.column>
                    <flux:table.column>{{ __('tenants.phone') }}</flux:table.column>
                    <flux:table.column>{{ __('tenants.email') }}</flux:table.column>
                    <flux:table.column>{{ __('tenants.contracts') }}</flux:table.column>
                    <flux:table.column>{{ __('common.status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('common.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($tenants as $tenant)
                        <flux:table.row :key="$tenant->id">
                            <flux:table.cell>
                                <a href="{{ route('tenants.show', $tenant) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $tenant->full_name }}
                                </a>
                                @if ($tenant->national_id)
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $tenant->national_id }}</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>{{ $tenant->phone }}</flux:table.cell>
                            <flux:table.cell>{{ $tenant->email ?: '—' }}</flux:table.cell>

                            <flux:table.cell>
                                {{ trans_choice('tenants.contracts_count', $tenant->contracts_count, ['count' => $tenant->contracts_count]) }}
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($tenant->archived_at !== null)
                                    <flux:badge size="sm" color="zinc">{{ __('common.archived') }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="green">{{ __('common.active') }}</flux:badge>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button :href="route('tenants.show', $tenant)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('common.view')" />
                                    <flux:button :href="route('tenants.edit', $tenant)" wire:navigate size="sm" variant="ghost" icon="pencil-square" :tooltip="__('common.edit')" />

                                    @if ($tenant->archived_at !== null)
                                        <flux:button wire:click="restore({{ $tenant->id }})" wire:confirm="{{ __('tenants.restore_confirm') }}" size="sm" variant="ghost" icon="arrow-uturn-left" :tooltip="__('common.restore')" />
                                    @else
                                        <flux:button wire:click="archive({{ $tenant->id }})" wire:confirm="{{ __('tenants.archive_confirm') }}" size="sm" variant="ghost" icon="archive-box" :tooltip="__('common.archive')" />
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
