<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('expenses.categories') }}</flux:heading>
            <flux:text class="mt-1">{{ __('expenses.categories_description') }}</flux:text>
        </div>

        <flux:button href="{{ route('expenses.index') }}" wire:navigate icon="arrow-left" variant="ghost">
            {{ __('expenses.expenses') }}
        </flux:button>
    </div>

    <flux:card class="space-y-4 p-6">
        <div class="flex items-center justify-between gap-3">
            <flux:heading>{{ $editingId !== null ? __('expenses.edit_category') : __('expenses.new_category') }}</flux:heading>

            @if ($editingId !== null)
                <flux:button wire:click="cancelEdit" size="sm" variant="ghost" icon="x-mark">
                    {{ __('expenses.cancel') }}
                </flux:button>
            @endif
        </div>

        <form wire:submit="save" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <flux:input wire:model="name" :label="__('expenses.category_name')" required />
                <flux:input wire:model="description" :label="__('expenses.category_description')" />
                <flux:input wire:model="icon" :label="__('expenses.icon')" :description="__('expenses.icon_hint')" />
                <flux:input wire:model="color" :label="__('expenses.color')" :description="__('expenses.color_hint')" placeholder="#2563eb" />
            </div>

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('expenses.save') }}
                </flux:button>
            </div>
        </form>
    </flux:card>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('expenses.search_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="status" class="sm:max-w-48" aria-label="{{ __('expenses.all_statuses') }}">
            <flux:select.option value="active">{{ __('expenses.active') }}</flux:select.option>
            <flux:select.option value="archived">{{ __('expenses.archived') }}</flux:select.option>
            <flux:select.option value="all">{{ __('expenses.all_states') }}</flux:select.option>
        </flux:select>
    </div>

    @if ($categories->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.tag class="size-6" />
                </div>

                <div>
                    <flux:heading>{{ $search !== '' ? __('expenses.no_results') : __('expenses.no_categories') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('expenses.no_categories_description') }}</flux:text>
                </div>
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('expenses.category_name') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.category_description') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.expenses') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.all_statuses') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('expenses.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($categories as $category)
                        <flux:table.row :key="$category->id">
                            <flux:table.cell>
                                <div class="flex items-center gap-2">
                                    @if ($category->color)
                                        <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $category->color }}"></span>
                                    @endif

                                    <span class="font-medium text-zinc-900 dark:text-white">{{ $category->name }}</span>

                                    @if ($category->icon)
                                        <flux:icon :icon="$category->icon" class="size-4 text-zinc-500 dark:text-zinc-400" />
                                    @endif
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                <span class="text-sm text-zinc-600 dark:text-zinc-300">{{ $category->description ?: '—' }}</span>
                            </flux:table.cell>

                            <flux:table.cell>
                                {{ trans_choice('expenses.expense_count', $category->expenses_count, ['count' => $category->expenses_count]) }}
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($category->isArchived())
                                    <flux:badge size="sm" color="zinc">{{ __('expenses.archived') }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="green">{{ __('expenses.active') }}</flux:badge>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button wire:click="edit({{ $category->id }})" size="sm" variant="ghost" icon="pencil-square" :tooltip="__('expenses.edit')" />

                                    @if ($category->isArchived())
                                        <flux:button wire:click="restore({{ $category->id }})" size="sm" variant="ghost" icon="arrow-uturn-left" :tooltip="__('expenses.restore')" />
                                    @else
                                        <flux:button wire:click="archive({{ $category->id }})" wire:confirm="{{ __('expenses.archive') }} ?" size="sm" variant="ghost" icon="archive-box" :tooltip="__('expenses.archive')" />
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
