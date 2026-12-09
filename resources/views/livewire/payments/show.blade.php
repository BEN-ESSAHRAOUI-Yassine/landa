<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('payments.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">{{ __('payments.back') }}</flux:button>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl"><x-money :centimes="$payment->amount" /></flux:heading>
                <flux:badge size="sm" :color="$payment->status->color()">{{ $payment->status->label() }}</flux:badge>
            </div>
            <flux:text class="mt-1">
                {{ $payment->tenant->full_name }} · {{ $payment->payment_date->translatedFormat('d M Y') }} · {{ $payment->payment_method->label() }}
                @if ($payment->contract !== null) · {{ $payment->contract->unit->property->name }} · {{ $payment->contract->unit->name }} @endif
            </flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            @if (! $payment->isVoid())
                <flux:button :href="route('payments.edit', $payment)" wire:navigate icon="pencil-square">{{ __('payments.edit') }}</flux:button>
                <flux:button wire:click="startVoiding" variant="ghost" icon="x-circle">{{ __('payments.void') }}</flux:button>
            @endif
        </div>
    </div>

    @if ($voiding)
        <flux:card class="space-y-4 p-6">
            <flux:heading>{{ __('payments.void') }}</flux:heading>
            <form wire:submit="void" class="space-y-4">
                <flux:input wire:model="void_reason" :label="__('payments.void_reason')" required />
                <div class="flex justify-end gap-2">
                    <flux:button type="button" wire:click="cancelVoiding" variant="ghost">{{ __('payments.cancel') }}</flux:button>
                    <flux:button type="submit" variant="danger">{{ __('payments.confirm_void') }}</flux:button>
                </div>
            </form>
        </flux:card>
    @endif

    <flux:card class="p-6">
        <flux:heading>{{ __('payments.breakdown') }}</flux:heading>

        @if ($payment->components->isEmpty())
            <flux:text class="mt-3">{{ __('payments.no_breakdown') }}</flux:text>
        @else
            <flux:table class="mt-3">
                <flux:table.columns>
                    <flux:table.column>{{ __('payments.component_label') }}</flux:table.column>
                    <flux:table.column>{{ __('payments.component_kind') }}</flux:table.column>
                    <flux:table.column>{{ __('payments.allocation') }}</flux:table.column>
                    <flux:table.column>{{ __('payments.included') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('payments.component_amount') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($payment->components as $line)
                        <flux:table.row :key="$line->id">
                            <flux:table.cell>{{ $line->label }}</flux:table.cell>
                            <flux:table.cell>{{ $line->kind->label() }}</flux:table.cell>
                            <flux:table.cell>{{ $line->allocation?->bill?->title ?? '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="$line->included_in_total ? 'green' : 'amber'">
                                    {{ $line->included_in_total ? __('payments.included') : __('payments.additional') }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end"><x-money :centimes="$line->amount" /></flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </flux:card>

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('payments.audit_trail') }}</flux:heading>
        @if ($auditLogs->isEmpty())
            <flux:card class="p-6"><flux:text>{{ __('payments.audit_no_entries') }}</flux:text></flux:card>
        @else
            <flux:card class="p-0">
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($auditLogs as $log)
                        <li class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $log->label() }}</span>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $log->user?->name ?? __('payments.audit_system') }} · {{ $log->created_at?->translatedFormat('d M Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </flux:card>
        @endif
    </div>
</div>