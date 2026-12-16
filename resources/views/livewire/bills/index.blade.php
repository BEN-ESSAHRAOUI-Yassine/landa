<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('bills.title') }}</flux:heading>
            <flux:text class="mt-1">{{ __('bills.description') }}</flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('bill-categories.index')" wire:navigate icon="tag" variant="ghost">{{ __('bills.categories') }}</flux:button>
            <flux:button :href="route('bills.create')" wire:navigate icon="plus" variant="primary">{{ __('bills.new_bill') }}</flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('bills.known_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$knownTotal" /></flux:heading>
        </flux:card>
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('bills.allocated_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1"><x-money :centimes="$allocatedTotal" /></flux:heading>
        </flux:card>
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('bills.unknown_count') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ $unknownCount }}</flux:heading>
        </flux:card>
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('bills.excluded_total') }}</flux:text>
            <flux:heading size="lg" class="mt-1 text-zinc-500"><x-money :centimes="$excludedTotal" /></flux:heading>
            <flux:text class="mt-1 text-xs">{{ __('bills.excluded_count', ['count' => $excludedCount]) }}</flux:text>
        </flux:card>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('bills.search_placeholder')" icon="magnifying-glass" class="sm:max-w-xs" />
        <flux:select wire:model.live="category" class="sm:max-w-52" aria-label="{{ __('bills.category') }}">
            <flux:select.option value="">{{ __('bills.all_categories') }}</flux:select.option>
            @foreach ($categories as $option)
                <flux:select.option :value="(string) $option->id">{{ $option->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="property" class="sm:max-w-52" aria-label="{{ __('bills.property') }}">
            <flux:select.option value="">{{ __('bills.all_properties') }}</flux:select.option>
            @foreach ($properties as $option)
                <flux:select.option :value="(string) $option->id">{{ $option->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="amount" class="sm:max-w-44" aria-label="{{ __('bills.amount') }}">
            <flux:select.option value="">{{ __('bills.all_amounts') }}</flux:select.option>
            <flux:select.option value="known">{{ __('bills.known_amounts') }}</flux:select.option>
            <flux:select.option value="unknown">{{ __('bills.unknown_amounts') }}</flux:select.option>
        </flux:select>
        <flux:select wire:model.live="calculation" class="sm:max-w-52" aria-label="{{ __('bills.calculation') }}">
            <flux:select.option value="all">{{ __('bills.all_calculations') }}</flux:select.option>
            <flux:select.option value="counted">{{ __('bills.counted_only') }}</flux:select.option>
            <flux:select.option value="excluded">{{ __('bills.excluded_only') }}</flux:select.option>
        </flux:select>
        <flux:select wire:model.live="state" class="sm:max-w-40" aria-label="{{ __('bills.state') }}">
            <flux:select.option value="active">{{ __('bills.active') }}</flux:select.option>
            <flux:select.option value="archived">{{ __('bills.archived') }}</flux:select.option>
            <flux:select.option value="all">{{ __('bills.all_states') }}</flux:select.option>
        </flux:select>
        @if ($hasFilters)
            <flux:button wire:click="clearFilters" icon="x-mark" variant="ghost">{{ __('bills.reset') }}</flux:button>
        @endif
    </div>

    @if ($bills->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300"><flux:icon.document-currency-dollar class="size-6" /></div>
                <div>
                    <flux:heading>{{ $hasFilters ? __('bills.no_results') : __('bills.no_bills') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('bills.no_bills_hint') }}</flux:text>
                </div>
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$bills">
                <flux:table.columns>
                    <flux:table.column>{{ __('bills.billing_period') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.title_label') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.category') }}</flux:table.column>
                    <flux:table.column>{{ __('bills.property') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.amount') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.allocated') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('bills.actions') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($bills as $bill)
                        <flux:table.row :key="$bill->id" :class="$bill->isArchived() ? 'opacity-60' : ''">
                            <flux:table.cell>
                                <a href="{{ route('bills.show', $bill) }}" wire:navigate class="font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $bill->billingPeriodLabel() }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $bill->title }}
                                <span class="block text-xs text-zinc-500">{{ $bill->supplier }}</span>
                                <span class="mt-1 flex flex-wrap gap-1">
                                    @if ($bill->isArchived())<flux:badge size="sm" color="zinc">{{ __('bills.archived') }}</flux:badge>@endif
                                    @if ($bill->paid_before_ownership)<flux:badge size="sm" color="amber">{{ __('bills.paid_before_ownership_short') }}</flux:badge>@endif
                                    @if ($bill->excluded_from_reports)<flux:badge size="sm" color="zinc">{{ __('bills.excluded_short') }}</flux:badge>@endif
                                    @if ($bill->paid_to_supplier)<flux:badge size="sm" color="green">{{ __('bills.paid_to_supplier') }}</flux:badge>@endif
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $bill->category?->name ?? '—' }}
                                @if ($bill->category?->utility_type !== null)
                                    <span class="block text-xs text-zinc-500">{{ $bill->category->utility_type->label() }}</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ $bill->unit?->property?->name ?? $bill->property?->name ?? '—' }}@if ($bill->unit)<span class="block text-xs text-zinc-500">{{ $bill->unit->name }}</span>@endif</flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$bill->amount" /></flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$bill->allocations->sum('amount')" /></flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button :href="route('bills.show', $bill)" wire:navigate size="sm" variant="ghost" icon="eye" />
                                    <flux:button :href="route('bills.edit', $bill)" wire:navigate size="sm" variant="ghost" icon="pencil-square" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif
</div>
