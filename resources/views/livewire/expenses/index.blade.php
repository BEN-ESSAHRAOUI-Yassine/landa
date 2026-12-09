<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('expenses.expenses') }}</flux:heading>
            <flux:text class="mt-1">{{ __('expenses.expenses_description') }}</flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('expense-categories.index')" wire:navigate icon="tag" variant="ghost">
                {{ __('expenses.categories') }}
            </flux:button>

            <flux:button :href="route('expenses.create')" wire:navigate icon="plus" variant="primary">
                {{ __('expenses.new_expense') }}
            </flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('expenses.paid_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$paidTotal" /></flux:heading>
            <flux:text class="mt-1 text-xs">{{ trans_choice('expenses.expense_count', $paidCount, ['count' => $paidCount]) }}</flux:text>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('expenses.unpaid_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$unpaidTotal" /></flux:heading>
            <flux:text class="mt-1 text-xs">{{ trans_choice('expenses.expense_count', $unpaidCount, ['count' => $unpaidCount]) }}</flux:text>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('expenses.unknown_amount_count') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ $unknownCount }}</flux:heading>
            <flux:text class="mt-1 text-xs">{{ __('expenses.amount_unknown_hint') }}</flux:text>
        </flux:card>
    </div>

    @php($hasFilters = $search !== '' || $category !== '' || $payment !== '' || $amount !== '' || $property !== '' || $month !== '' || $state !== 'active')

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('expenses.search_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="category" class="sm:max-w-52" aria-label="{{ __('expenses.category') }}">
            <flux:select.option value="">{{ __('expenses.all_categories') }}</flux:select.option>
            @foreach ($categories as $option)
                <flux:select.option :value="(string) $option->id">{{ $option->name }}{{ $option->isArchived() ? ' · '.__('expenses.archived') : '' }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="payment" class="sm:max-w-40" aria-label="{{ __('expenses.paid') }}">
            <flux:select.option value="">{{ __('expenses.all_payments') }}</flux:select.option>
            <flux:select.option value="paid">{{ __('expenses.paid') }}</flux:select.option>
            <flux:select.option value="unpaid">{{ __('expenses.unpaid') }}</flux:select.option>
        </flux:select>

        <flux:select wire:model.live="amount" class="sm:max-w-44" aria-label="{{ __('expenses.amount') }}">
            <flux:select.option value="">{{ __('expenses.all_amounts') }}</flux:select.option>
            <flux:select.option value="known">{{ __('expenses.known_amounts') }}</flux:select.option>
            <flux:select.option value="unknown">{{ __('expenses.unknown_amounts') }}</flux:select.option>
        </flux:select>

        <flux:select wire:model.live="property" class="sm:max-w-52" aria-label="{{ __('expenses.property') }}">
            <flux:select.option value="">{{ __('expenses.all_properties') }}</flux:select.option>
            @foreach ($properties as $option)
                <flux:select.option :value="(string) $option->id">{{ $option->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model.live="month" type="month" class="sm:max-w-40" aria-label="{{ __('expenses.expense_date') }}" />

        <flux:select wire:model.live="state" class="sm:max-w-40" aria-label="{{ __('expenses.all_states') }}">
            <flux:select.option value="active">{{ __('expenses.active') }}</flux:select.option>
            <flux:select.option value="archived">{{ __('expenses.archived') }}</flux:select.option>
            <flux:select.option value="all">{{ __('expenses.all_states') }}</flux:select.option>
        </flux:select>

        @if ($hasFilters)
            <flux:button wire:click="clearFilters" icon="x-mark" variant="ghost">
                {{ __('expenses.reset') }}
            </flux:button>
        @endif
    </div>

    @if ($expenses->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.receipt-percent class="size-6" />
                </div>

                <div>
                    <flux:heading>{{ $hasFilters ? __('expenses.no_results') : __('expenses.no_expenses') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('expenses.no_expenses_description') }}</flux:text>
                </div>

                @if (! $hasFilters)
                    <flux:button :href="route('expenses.create')" wire:navigate icon="plus" variant="primary">
                        {{ __('expenses.new_expense') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$expenses">
                <flux:table.columns>
                    <flux:table.column>{{ __('expenses.expense_date') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.description') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.category') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.property') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('expenses.amount') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.paid') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('expenses.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($expenses as $expense)
                        <flux:table.row :key="$expense->id" :class="$expense->isArchived() ? 'opacity-60' : ''">
                            <flux:table.cell>
                                <a href="{{ route('expenses.show', $expense) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $expense->expense_date->translatedFormat('d M Y') }}
                                </a>
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="flex flex-col">
                                    <span class="font-medium text-zinc-900 dark:text-white">{{ $expense->description }}</span>

                                    @if ($expense->isArchived())
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('expenses.archived') }}</span>
                                    @endif
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($expense->category !== null)
                                    <span class="inline-flex items-center gap-1.5 text-sm text-zinc-700 dark:text-zinc-200">
                                        @if ($expense->category->color)
                                            <span class="size-2.5 rounded-full" style="background-color: {{ $expense->category->color }}"></span>
                                        @endif
                                        {{ $expense->category->name }}
                                    </span>
                                @else
                                    <span class="text-sm text-zinc-500 dark:text-zinc-400">—</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>
                                <span class="text-sm text-zinc-700 dark:text-zinc-200">
                                    {{ $expense->unit?->property?->name ?? $expense->property?->name ?? __('expenses.portfolio_wide') }}
                                </span>

                                @if ($expense->unit !== null)
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $expense->unit->name }}</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <x-money :centimes="$expense->amount_centimes" />
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($expense->is_paid)
                                    <flux:badge size="sm" color="green">{{ __('expenses.paid') }}</flux:badge>

                                    @if ($expense->payment_date !== null)
                                        <span class="mt-1 block text-xs text-zinc-500 dark:text-zinc-400">
                                            {{ $expense->payment_date->translatedFormat('d M Y') }}
                                        </span>
                                    @endif
                                @else
                                    <flux:badge size="sm" color="amber" class="!text-amber-800">{{ __('expenses.unpaid') }}</flux:badge>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button :href="route('expenses.show', $expense)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('expenses.view')" />

                                    @if ($expense->isArchived())
                                        <flux:button wire:click="restore({{ $expense->id }})" size="sm" variant="ghost" icon="arrow-uturn-left" :tooltip="__('expenses.restore')" />
                                    @else
                                        <flux:button :href="route('expenses.edit', $expense)" wire:navigate size="sm" variant="ghost" icon="pencil-square" :tooltip="__('expenses.edit')" />
                                        <flux:button wire:click="archive({{ $expense->id }})" wire:confirm="{{ __('expenses.archive') }} ?" size="sm" variant="ghost" icon="archive-box" :tooltip="__('expenses.archive')" />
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
