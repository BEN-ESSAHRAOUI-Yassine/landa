<div class="max-w-4xl space-y-6">
    <div>
        <flux:button :href="route('rent.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('common.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">{{ __('rent.generate_title') }}</flux:heading>
        <flux:text class="mt-1">{{ __('rent.generate_description') }}</flux:text>
    </div>

    <form wire:submit="generate" class="space-y-5">
        <flux:card class="space-y-5 p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model.live="month"
                    type="month"
                    :label="__('rent.month')"
                    :description="__('rent.month_hint')"
                    required
                />

                <flux:select wire:model.live="property_id" :label="__('rent.property')">
                    <flux:select.option value="">{{ __('rent.all_properties') }}</flux:select.option>
                    @foreach ($properties as $property)
                        <flux:select.option :value="(string) $property->id">{{ $property->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:select wire:model.live="contract_id" :label="__('rent.contract')">
                <flux:select.option value="">{{ __('rent.all_contracts') }}</flux:select.option>
                @foreach ($contracts as $contract)
                    <flux:select.option :value="(string) $contract->id">
                        {{ $contract->unit->property->name }} · {{ $contract->unit->name }} · {{ $contract->tenant->full_name }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex justify-end">
                <flux:button
                    type="submit"
                    variant="primary"
                    icon="banknotes"
                    :disabled="$preview === null || $preview['creatable'] === 0"
                >
                    {{ __('rent.generate_action') }}
                </flux:button>
            </div>
        </flux:card>
    </form>

    @if ($report !== null)
        <flux:callout color="green" icon="check-circle">
            <flux:callout.heading>{{ __('rent.generated_message') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('rent.created_count', ['count' => $report['created']]) }}
                ·
                {{ __('rent.skipped_count', ['count' => $report['skipped']]) }}
            </flux:callout.text>

            @if (count($report['rows']) > 0)
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($report['rows'] as $row)
                        <li class="flex items-center gap-2">
                            @if ($row['created'])
                                <flux:icon.check class="size-4 text-green-600" />
                                <span>{{ $row['label'] }}</span>
                            @else
                                <flux:icon.minus-circle class="size-4 text-amber-600" />
                                <span>{{ $row['label'] }} — {{ __('rent.reasons.'.$row['reason']) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:callout>
    @endif

    <div class="space-y-3">
        <div>
            <flux:heading size="lg">{{ __('rent.preview') }}</flux:heading>
            <flux:text class="mt-1">{{ __('rent.preview_description') }}</flux:text>
        </div>

        @if ($preview === null)
            <flux:card class="p-6">
                <flux:text>{{ __('rent.month_hint') }}</flux:text>
            </flux:card>
        @elseif (count($preview['rows']) === 0)
            <flux:card class="p-6">
                <flux:text>{{ __('rent.no_active_contracts') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('contracts.tenant') }}</flux:table.column>
                        <flux:table.column>{{ __('rent.property') }}</flux:table.column>
                        <flux:table.column>{{ __('rent.period') }}</flux:table.column>
                        <flux:table.column>{{ __('rent.due_date') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('rent.expected_amount') }}</flux:table.column>
                        <flux:table.column>{{ __('rent.status') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($preview['rows'] as $row)
                            <flux:table.row :key="$row['contract']->id">
                                <flux:table.cell>{{ $row['contract']->tenant->full_name }}</flux:table.cell>

                                <flux:table.cell>
                                    <span class="block text-sm text-zinc-900 dark:text-white">{{ $row['contract']->unit->property->name }}</span>
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $row['contract']->unit->name }}</span>
                                </flux:table.cell>

                                <flux:table.cell>{{ $preview['month']->translatedFormat('F Y') }}</flux:table.cell>

                                <flux:table.cell>
                                    {{ $preview['month']->copy()->addDays(max(1, min(28, $row['contract']->due_day)) - 1)->translatedFormat('d M Y') }}
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <x-money :centimes="$row['contract']->monthly_rent_centimes" />
                                </flux:table.cell>

                                <flux:table.cell>
                                    @if ($row['reason'] === null)
                                        <flux:badge size="sm" color="green">{{ __('rent.will_create') }}</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="amber" class="!text-amber-800">{{ __('rent.reasons.'.$row['reason']) }}</flux:badge>

                                        @if ($row['existing'] !== null)
                                            <a href="{{ route('rent.show', $row['existing']) }}" wire:navigate class="ml-2 text-xs text-zinc-600 underline dark:text-zinc-300">
                                                {{ __('rent.view') }}
                                            </a>
                                        @endif
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card>

            <div class="flex items-center justify-between text-sm text-zinc-600 dark:text-zinc-300">
                <span>{{ __('rent.will_create') }} : {{ $preview['creatable'] }}</span>
                <span>{{ __('rent.skipped') }} : {{ $preview['skipped'] }}</span>
            </div>

            @if ($preview['creatable'] === 0)
                <flux:text>{{ __('rent.nothing_to_generate') }}</flux:text>
            @endif
        @endif
    </div>
</div>
