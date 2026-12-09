<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('contracts.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('common.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $contract->unit->property->name }} · {{ $contract->unit->name }}</flux:heading>
                <flux:badge size="sm" :color="$contract->status->color()">{{ $contract->status->label() }}</flux:badge>

                @if ($contract->overlap_confirmed)
                    <flux:badge size="sm" color="amber" class="!text-amber-800" icon="exclamation-triangle">{{ __('contracts.overlap_badge') }}</flux:badge>
                @endif
            </div>

            <flux:text class="mt-1">{{ __('contracts.show') }} #{{ $contract->id }}</flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($contract->status->value === 'draft')
                <flux:button wire:click="activate" icon="play" variant="primary">
                    {{ __('contracts.activate') }}
                </flux:button>
            @endif

            @if ($contract->status->value === 'active')
                <flux:button wire:click="complete" icon="check-circle">
                    {{ __('contracts.complete') }}
                </flux:button>
            @endif

            @if (in_array($contract->status->value, ['draft', 'active'], true))
                <flux:button :href="route('contracts.edit', $contract)" wire:navigate icon="pencil-square">
                    {{ __('common.edit') }}
                </flux:button>
            @endif

            <flux:button :href="route('payments.index', ['tenant' => $contract->tenant_id])" wire:navigate icon="banknotes">
                {{ __('payments.title') }}
            </flux:button>
        </div>
    </div>

    <flux:error name="activation" />

    <flux:card class="p-6">
        <flux:heading>{{ __('contracts.details') }}</flux:heading>

        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.unit') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">
                    <a href="{{ route('properties.show', $contract->unit->property) }}" wire:navigate class="hover:underline">
                        {{ $contract->unit->property->name }} · {{ $contract->unit->name }}
                    </a>
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.tenant') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">
                    <a href="{{ route('tenants.show', $contract->tenant) }}" wire:navigate class="hover:underline">
                        {{ $contract->tenant->full_name }}
                    </a>
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.period') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">
                    {{ $contract->start_date->translatedFormat('d M Y') }}
                    → {{ $contract->end_date?->translatedFormat('d M Y') ?? __('contracts.open_ended') }}
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.monthly_rent') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $monthlyRent->format() }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.deposit') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $deposit?->format() ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.due_day') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $contract->due_day }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.payment_frequency') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $contract->payment_frequency->label() }}</dd>
            </div>

            @if ($contract->terminated_at !== null)
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.termination_date') }}</dt>
                    <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $contract->terminated_at->translatedFormat('d M Y') }}</dd>
                </div>
            @endif

            @if ($contract->termination_reason)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.termination_reason') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $contract->termination_reason }}</dd>
                </div>
            @endif

            @if ($contract->notes)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('contracts.notes') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $contract->notes }}</dd>
                </div>
            @endif
        </dl>
    </flux:card>

    <x-documents-panel
        :documents="$contract->documents"
        :create-url="route('documents.create', ['contract' => $contract->id, 'category' => 'contract'])"
    />

    @if (in_array($contract->status->value, ['draft', 'active'], true))
        <flux:card class="p-6">
            <flux:heading>{{ __('contracts.terminate') }}</flux:heading>
            <flux:text class="mt-1">{{ __('contracts.terminate_hint') }}</flux:text>

            <form wire:submit="terminate" class="mt-4 space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input
                        wire:model="termination_date"
                        type="date"
                        :label="__('contracts.termination_date')"
                        :min="$contract->start_date->toDateString()"
                        required
                    />

                    <flux:input wire:model="termination_reason" :label="__('contracts.termination_reason')" />
                </div>

                <div class="flex justify-end">
                    <flux:button type="submit" variant="danger" icon="x-circle">
                        {{ __('contracts.confirm_termination') }}
                    </flux:button>
                </div>
            </form>
        </flux:card>
    @endif
</div>
