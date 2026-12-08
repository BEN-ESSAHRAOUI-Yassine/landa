<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('tenants.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('common.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $tenant->full_name }}</flux:heading>

                @if ($tenant->archived_at !== null)
                    <flux:badge size="sm" color="zinc" icon="archive-box">{{ __('common.archived') }}</flux:badge>
                @endif
            </div>

            <flux:text class="mt-1">{{ $tenant->phone }}@if ($tenant->email) · {{ $tenant->email }}@endif</flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('contracts.create', ['tenant' => $tenant->id])" wire:navigate icon="plus" variant="primary">
                {{ __('tenants.create_contract') }}
            </flux:button>

            <flux:button :href="route('tenants.edit', $tenant)" wire:navigate icon="pencil-square">
                {{ __('common.edit') }}
            </flux:button>

            @if ($tenant->archived_at !== null)
                <flux:button wire:click="restore" wire:confirm="{{ __('tenants.restore_confirm') }}" icon="arrow-uturn-left" variant="ghost">
                    {{ __('common.restore') }}
                </flux:button>
            @else
                <flux:button wire:click="archive" wire:confirm="{{ __('tenants.archive_confirm') }}" icon="archive-box" variant="ghost">
                    {{ __('common.archive') }}
                </flux:button>
            @endif
        </div>
    </div>

    <flux:card class="p-6">
        <flux:heading>{{ __('tenants.details') }}</flux:heading>

        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('tenants.phone') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $tenant->phone }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('tenants.email') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $tenant->email ?: '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('tenants.national_id') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $tenant->national_id ?: '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('tenants.contact_address') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $tenant->contact_address ?: '—' }}</dd>
            </div>

            @if ($tenant->notes)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('tenants.notes') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $tenant->notes }}</dd>
                </div>
            @endif
        </dl>
    </flux:card>

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('tenants.contracts') }}</flux:heading>

        @if ($contracts->isEmpty())
            <flux:card class="p-6">
                <flux:text>{{ __('tenants.no_contracts') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('contracts.unit') }}</flux:table.column>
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
                                        {{ $contract->unit->property->name }} · {{ $contract->unit->name }}
                                    </a>
                                </flux:table.cell>

                                <flux:table.cell>
                                    {{ $contract->start_date->translatedFormat('d M Y') }}
                                    →
                                    {{ $contract->end_date?->translatedFormat('d M Y') ?? __('contracts.open_ended') }}
                                </flux:table.cell>

                                <flux:table.cell>
                                    <x-money :centimes="$contract->monthly_rent_centimes" />
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$contract->status->color()">{{ $contract->status->label() }}</flux:badge>
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <flux:button :href="route('contracts.show', $contract)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('common.view')" />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        @endif
    </div>
</div>
