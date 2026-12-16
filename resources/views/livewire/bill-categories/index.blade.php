<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('bills.categories') }}</flux:heading>
            <flux:text class="mt-1">{{ __('bills.categories_description') }}</flux:text>
        </div>
        <flux:button :href="route('bills.index')" wire:navigate icon="arrow-left" variant="ghost">{{ __('bills.title') }}</flux:button>
    </div>

    <flux:card class="space-y-4 p-6">
        <div class="flex items-center justify-between">
            <flux:heading>{{ $editingId !== null ? __('bills.edit_category') : __('bills.new_category') }}</flux:heading>
            @if ($editingId !== null)
                <flux:button wire:click="cancelEdit" size="sm" variant="ghost" icon="x-mark">{{ __('bills.cancel') }}</flux:button>
            @endif
        </div>

        <form wire:submit="save" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <flux:input wire:model="name" :label="__('bills.category_name')" required />
                <flux:input wire:model="description" :label="__('bills.category_description')" />
                <flux:select wire:model="utilityType" :label="__('bills.utility_type')">
                    <flux:select.option value="">{{ __('bills.no_utility_type') }}</flux:select.option>
                    @foreach ($utilityTypes as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="icon" :label="__('bills.icon')" />
                <flux:input wire:model="color" :label="__('bills.color')" placeholder="#2563eb" />
            </div>
            <div class="flex justify-end"><flux:button type="submit" variant="primary" icon="check">{{ __('bills.save') }}</flux:button></div>
        </form>
    </flux:card>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('bills.category_search')" icon="magnifying-glass" class="sm:max-w-xs" />
        <flux:select wire:model.live="status" class="sm:max-w-48">
            <flux:select.option value="active">{{ __('bills.active') }}</flux:select.option>
            <flux:select.option value="archived">{{ __('bills.archived') }}</flux:select.option>
            <flux:select.option value="all">{{ __('bills.all_states') }}</flux:select.option>
        </flux:select>
    </div>

    <flux:card class="p-0">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('bills.category_name') }}</flux:table.column>
                <flux:table.column>{{ __('bills.category_description') }}</flux:table.column>
                <flux:table.column>{{ __('bills.utility_type') }}</flux:table.column>
                <flux:table.column>{{ __('bills.bill_count') }}</flux:table.column>
                <flux:table.column>{{ __('bills.status') }}</flux:table.column>
                <flux:table.column align="end">{{ __('bills.actions') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($categories as $category)
                    <flux:table.row :key="$category->id">
                        <flux:table.cell><span class="font-medium">{{ $category->name }}</span></flux:table.cell>
                        <flux:table.cell>{{ $category->description ?: '—' }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($category->utility_type !== null)
                                <flux:badge size="sm" color="blue">{{ $category->utility_type->label() }}</flux:badge>
                            @else
                                <span class="text-sm text-zinc-500">—</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $category->bills_count }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($category->isArchived())
                                <flux:badge size="sm" color="zinc">{{ __('bills.archived') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="green">{{ __('bills.active') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                <flux:button wire:click="edit({{ $category->id }})" size="sm" variant="ghost" icon="pencil-square" />
                                @if ($category->isArchived())
                                    <flux:button wire:click="restore({{ $category->id }})" size="sm" variant="ghost" icon="arrow-uturn-left" />
                                @else
                                    <flux:button wire:click="archive({{ $category->id }})" wire:confirm="{{ __('bills.archive_confirm') }}" size="sm" variant="ghost" icon="archive-box" />
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6">{{ __('bills.no_categories') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>
</div>