<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('expenses.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('expenses.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $expense->description }}</flux:heading>

                @if ($expense->is_paid)
                    <flux:badge size="sm" color="green">{{ __('expenses.paid') }}</flux:badge>
                @else
                    <flux:badge size="sm" color="amber" class="!text-amber-800">{{ __('expenses.unpaid') }}</flux:badge>
                @endif

                @if ($expense->isArchived())
                    <flux:badge size="sm" color="zinc">{{ __('expenses.archived') }}</flux:badge>
                @endif
            </div>

            <flux:text class="mt-1">
                {{ $expense->expense_date->translatedFormat('d M Y') }}

                @if ($expense->category !== null)
                    · {{ $expense->category->name }}
                @endif

                · {{ $expense->unit?->property?->name ?? $expense->property?->name ?? __('expenses.portfolio_wide') }}

                @if ($expense->unit !== null)
                    · {{ $expense->unit->name }}
                @endif
            </flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            @if (! $expense->isArchived())
                <flux:button :href="route('expenses.edit', $expense)" wire:navigate icon="pencil-square">
                    {{ __('expenses.edit') }}
                </flux:button>

                <flux:button wire:click="archive" wire:confirm="{{ __('expenses.archive') }} ?" variant="ghost" icon="archive-box">
                    {{ __('expenses.archive') }}
                </flux:button>
            @else
                <flux:button wire:click="restore" variant="ghost" icon="arrow-uturn-left">
                    {{ __('expenses.restore') }}
                </flux:button>
            @endif
        </div>
    </div>

    @if (! $expense->isAmountKnown())
        <flux:callout color="blue" icon="information-circle">
            <flux:callout.text>{{ __('expenses.amount_unknown_hint') }}</flux:callout.text>
        </flux:callout>
    @endif

    <flux:card class="p-6">
        <flux:heading>{{ __('expenses.expense_details') }}</flux:heading>

        <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.expense_date') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $expense->expense_date->translatedFormat('d M Y') }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.amount') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white"><x-money :centimes="$expense->amount_centimes" /></dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.category') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $expense->category?->name ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.property') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $expense->unit?->property?->name ?? $expense->property?->name ?? __('expenses.portfolio_wide') }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.unit') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $expense->unit?->name ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.paid') }}</dt>
                <dd class="mt-1">
                    @if ($expense->is_paid)
                        <flux:badge size="sm" color="green">{{ __('expenses.paid') }}</flux:badge>
                    @else
                        <flux:badge size="sm" color="amber" class="!text-amber-800">{{ __('expenses.unpaid') }}</flux:badge>
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.payment_date') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $expense->payment_date?->translatedFormat('d M Y') ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.payment_method') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $expense->payment_method?->label() ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.payment_reference') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $expense->payment_reference ?: '—' }}</dd>
            </div>

            @if ($expense->notes)
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('expenses.notes') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $expense->notes }}</dd>
                </div>
            @endif
        </dl>
    </flux:card>

    <x-documents-panel
        :documents="$expense->documents"
        :create-url="route('documents.create', ['expense' => $expense->id, 'category' => 'expense_receipt'])"
    />

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('expenses.audit_trail') }}</flux:heading>

        @if ($auditLogs->isEmpty())
            <flux:card class="p-6">
                <flux:text>{{ __('expenses.audit_no_entries') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($auditLogs as $log)
                        <li class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $log->label() }}</span>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $log->user?->name ?? __('expenses.audit_system') }}
                                · {{ $log->created_at?->translatedFormat('d M Y H:i') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </flux:card>
        @endif
    </div>
</div>
