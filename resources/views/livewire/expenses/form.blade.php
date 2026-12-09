<div class="max-w-4xl space-y-6">
    <div>
        <flux:button :href="$expenseId !== null ? route('expenses.show', $expenseId) : route('expenses.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('expenses.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">
            {{ $expenseId !== null ? __('expenses.edit_expense') : __('expenses.create_expense') }}
        </flux:heading>
        <flux:text class="mt-1">{{ __('expenses.expenses_description') }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:card class="space-y-5 p-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <flux:input wire:model="description" :label="__('expenses.description')" required />
                </div>

                <flux:input wire:model="expense_date" type="date" :label="__('expenses.expense_date')" required />
                <flux:input wire:model="amount" :label="__('expenses.amount')" :description="__('expenses.amount_unknown_hint')" inputmode="decimal" />
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:select wire:model.live="propertyId" :label="__('expenses.property')">
                    <flux:select.option value="">{{ __('expenses.no_property') }}</flux:select.option>
                    @foreach ($properties as $property)
                        <flux:select.option :value="(string) $property->id">{{ $property->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="unitId" :label="__('expenses.unit')">
                    <flux:select.option value="">{{ __('expenses.no_unit') }}</flux:select.option>
                    @foreach ($units as $unit)
                        <flux:select.option :value="(string) $unit->id">{{ $unit->property->name }} · {{ $unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="categoryId" :label="__('expenses.category')">
                    <flux:select.option value="">{{ __('expenses.choose_category') }}</flux:select.option>
                    @foreach ($categories as $category)
                        <flux:select.option :value="(string) $category->id">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="rounded-lg border border-dashed border-zinc-300 p-4 dark:border-zinc-600">
                <flux:text class="mb-3 text-sm font-medium">{{ __('expenses.new_category') }}</flux:text>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <flux:input wire:model="newCategoryName" :label="__('expenses.category_name')" class="sm:max-w-xs" />
                    <flux:input wire:model="newCategoryDescription" :label="__('expenses.category_description')" class="sm:max-w-sm" />

                    <flux:button type="button" wire:click="createCategory" icon="plus" variant="ghost">
                        {{ __('expenses.add_category') }}
                    </flux:button>
                </div>
            </div>
        </flux:card>

        <flux:card class="space-y-5 p-6">
            <flux:checkbox
                wire:model.live="is_paid"
                :label="__('expenses.paid')"
                :description="__('expenses.paid_hint')"
            />

            @if ($is_paid)
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="payment_date" type="date" :label="__('expenses.payment_date')" />
                    <flux:select wire:model="payment_method" :label="__('expenses.payment_method')">
                        <flux:select.option value="">{{ __('expenses.all_payments') }}</flux:select.option>
                        @foreach ($methods as $value => $label)
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="payment_reference" :label="__('expenses.payment_reference')" />
                </div>
            @endif

            <flux:textarea wire:model="notes" :label="__('expenses.notes')" rows="3" />
        </flux:card>

        <div class="flex items-center justify-end gap-2">
            <flux:button :href="$expenseId !== null ? route('expenses.show', $expenseId) : route('expenses.index')" wire:navigate variant="ghost">
                {{ __('expenses.cancel') }}
            </flux:button>

            <flux:button type="submit" variant="primary">
                {{ __('expenses.save') }}
            </flux:button>
        </div>
    </form>
</div>
