<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route($meter->utility_type->value.'.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('common.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $meter->identifier }}</flux:heading>
                <flux:badge size="sm" color="blue" :icon="$meter->utility_type->icon()">{{ $meter->utility_type->label() }}</flux:badge>
                <flux:badge size="sm" :color="$meter->status->color()">{{ $meter->status->label() }}</flux:badge>
            </div>

            <flux:text class="mt-1">{{ $meter->locationLabel() }}</flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route($meter->utility_type->value.'.meters.edit', $meter)" wire:navigate icon="pencil-square">
                {{ __('utilities.edit') }}
            </flux:button>

            <flux:button
                :href="route('utility-bills.create', ['type' => $meter->utility_type->value, 'meter' => $meter->id])"
                wire:navigate
                icon="document-plus"
            >
                {{ __('utilities.create_bill') }}
            </flux:button>

            <flux:button wire:click="toggleStatus" wire:confirm="{{ $meter->isActive() ? __('utilities.deactivate_meter') : __('utilities.activate_meter') }}" variant="ghost" icon="power">
                {{ $meter->isActive() ? __('utilities.deactivate_meter') : __('utilities.activate_meter') }}
            </flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.total_consumption') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ \App\Support\Quantity::format($totalConsumption) }} {{ $meter->utility_type->unit() }}</flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.readings') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ count($readingRows) }}</flux:heading>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('utilities.installed_on') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ $meter->installed_on?->translatedFormat('d M Y') ?? '—' }}</flux:heading>
        </flux:card>
    </div>

    <flux:card class="space-y-4 p-6">
        <div>
            <flux:heading>{{ __('utilities.monthly_consumption') }}</flux:heading>
            <flux:text class="mt-1">{{ $meter->utility_type->unit() }}</flux:text>
        </div>

        <div class="flex h-40 items-end gap-1.5">
            @foreach ($series as $point)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $point['label'] }}">
                    <div
                        class="w-full rounded-t bg-zinc-800 dark:bg-zinc-200"
                        style="height: {{ $point['consumption'] > 0 ? max(3, round($point['consumption'] / $chartMax * 100)) : 1 }}%"
                    ></div>
                    <span class="text-[10px] text-zinc-500 dark:text-zinc-400">{{ $point['label'] }}</span>
                </div>
            @endforeach
        </div>
    </flux:card>

    <div class="grid gap-6 lg:grid-cols-2">
        <flux:card class="space-y-4 p-6">
            <div>
                <flux:heading>{{ __('utilities.add_reading') }}</flux:heading>

                @if ($meter->latestReading() !== null)
                    <flux:text class="mt-1">
                        {{ __('utilities.previous_reading') }} : {{ \App\Support\Quantity::format($meter->latestReading()->reading_value) }} {{ $meter->utility_type->unit() }}
                        · {{ $meter->latestReading()->reading_date->translatedFormat('d M Y') }}
                    </flux:text>
                @else
                    <flux:text class="mt-1">{{ __('utilities.first_reading') }}</flux:text>
                @endif
            </div>

            <form wire:submit="recordReading" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="reading_date" type="date" :label="__('utilities.reading_date')" required />
                    <flux:input wire:model="reading_value" :label="__('utilities.reading_value')" inputmode="decimal" required />
                </div>

                <flux:textarea wire:model="notes" :label="__('utilities.notes')" rows="2" />

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary" icon="plus">
                        {{ __('utilities.record_reading') }}
                    </flux:button>
                </div>
            </form>
        </flux:card>

        <flux:card class="space-y-3 p-6">
            <flux:heading>{{ __('utilities.recent_bills') }}</flux:heading>

            @if ($bills->isEmpty())
                <flux:text>{{ __('utilities.no_bills') }}</flux:text>
            @else
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($bills as $bill)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <div>
                                <a href="{{ route('utility-bills.show', $bill) }}" wire:navigate class="text-sm font-medium text-zinc-900 hover:underline dark:text-white">
                                    {{ $bill->invoice_number ?: __('utilities.bill_details') }}
                                </a>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $bill->period_start?->translatedFormat('d M Y') }} → {{ $bill->period_end?->translatedFormat('d M Y') }}
                                </span>
                            </div>

                            <div class="text-right">
                                <x-money :centimes="$bill->amount_centimes" class="text-sm font-medium" />
                                <flux:badge size="sm" :color="$bill->resolveStatus()->color()">{{ $bill->resolveStatus()->label() }}</flux:badge>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>
    </div>

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('utilities.reading_history') }}</flux:heading>

        @if (count($readingRows) === 0)
            <flux:card class="p-6">
                <flux:text>{{ __('utilities.no_readings') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('utilities.reading_date') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('utilities.reading_value') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('utilities.consumption') }}</flux:table.column>
                        <flux:table.column>{{ __('utilities.notes') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('utilities.actions') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($readingRows as $row)
                            <flux:table.row :key="$row['reading']->id">
                                <flux:table.cell>{{ $row['reading']->reading_date->translatedFormat('d M Y') }}</flux:table.cell>

                                <flux:table.cell align="end">
                                    {{ \App\Support\Quantity::format($row['reading']->reading_value) }}
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    @if ($row['consumption'] === null)
                                        <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('utilities.first_reading') }}</span>
                                    @else
                                        {{ \App\Support\Quantity::format($row['consumption']) }} {{ $meter->utility_type->unit() }}
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="text-sm text-zinc-600 dark:text-zinc-300">{{ $row['reading']->notes ?: '—' }}</span>
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <flux:button
                                        wire:click="startCorrecting({{ $row['reading']->id }})"
                                        size="sm"
                                        variant="ghost"
                                        icon="pencil-square"
                                        :tooltip="__('utilities.correct_reading')"
                                    />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        @endif

        @if ($correctingReadingId !== null)
            <flux:card class="space-y-4 p-6">
                <flux:heading>{{ __('utilities.correct_reading') }}</flux:heading>

                <form wire:submit="correctReading" class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="correction_value" :label="__('utilities.correction_value')" inputmode="decimal" required />
                        <flux:input wire:model="correction_notes" :label="__('utilities.notes')" />
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:button wire:click="cancelCorrecting" variant="ghost">
                            {{ __('utilities.cancel') }}
                        </flux:button>
                        <flux:button type="submit" variant="primary" icon="check">
                            {{ __('utilities.correct') }}
                        </flux:button>
                    </div>
                </form>
            </flux:card>
        @endif
    </div>

    @if ($meter->notes)
        <flux:card class="p-6">
            <flux:heading>{{ __('utilities.notes') }}</flux:heading>
            <flux:text class="mt-2 whitespace-pre-line">{{ $meter->notes }}</flux:text>
        </flux:card>
    @endif

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('utilities.audit_trail') }}</flux:heading>

        @if ($auditLogs->isEmpty())
            <flux:card class="p-6">
                <flux:text>{{ __('utilities.audit_no_entries') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($auditLogs as $log)
                        <li class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $log->label() }}</span>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $log->user?->name ?? __('utilities.audit_system') }}
                                · {{ $log->created_at?->translatedFormat('d M Y H:i') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </flux:card>
        @endif
    </div>
</div>
