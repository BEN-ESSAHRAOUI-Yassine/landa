<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('utility-bills.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('common.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $bill->invoice_number ?: __('utilities.bill_details') }}</flux:heading>
                <flux:badge size="sm" color="blue">{{ $bill->utility_type->label() }}</flux:badge>
                <flux:badge size="sm" :color="$status->color()">{{ $status->label() }}</flux:badge>
            </div>

            <flux:text class="mt-1">
                {{ $bill->unit?->property?->name ?? $bill->property?->name }}
                @if ($bill->unit !== null)
                    · {{ $bill->unit->name }}
                @endif
            </flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('utility-bills.edit', $bill)" wire:navigate icon="pencil-square">
                {{ __('utilities.edit') }}
            </flux:button>

            @if ($bill->meter !== null)
                <flux:button :href="route($bill->utility_type->value.'.meters.show', $bill->meter)" wire:navigate icon="bolt">
                    {{ __('utilities.meter') }}
                </flux:button>
            @endif
        </div>
    </div>

    <flux:card class="p-6">
        <flux:heading>{{ __('utilities.bill_details') }}</flux:heading>

        <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.period') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">
                    {{ $bill->period_start?->translatedFormat('d M Y') ?? '—' }}
                    →
                    {{ $bill->period_end?->translatedFormat('d M Y') ?? '—' }}
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.issue_date') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $bill->issue_date?->translatedFormat('d M Y') ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.due_date') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $bill->due_date?->translatedFormat('d M Y') ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.amount') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white"><x-money :centimes="$bill->amount_centimes" /></dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.fees') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">
                    @if ($bill->fees_centimes !== null)
                        <x-money :centimes="$bill->fees_centimes" />
                    @else
                        —
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.consumption') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">
                    @if ($bill->consumption !== null)
                        {{ \App\Support\Quantity::format($bill->consumption) }} {{ $bill->utility_type->unit() }}
                    @else
                        —
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.paid_amount') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white"><x-money :centimes="$paidCentimes" /></dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.balance') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white"><x-money :centimes="$balanceCentimes" /></dd>
            </div>

            @if ($bill->meter !== null)
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.meter') }}</dt>
                    <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $bill->meter->identifier }}</dd>
                </div>
            @endif

            @if ($bill->notes)
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('utilities.notes') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $bill->notes }}</dd>
                </div>
            @endif
        </dl>
    </flux:card>

    @if ($bill->amount_centimes === null)
        <flux:callout color="blue" icon="information-circle">
            <flux:callout.text>{{ __('utilities.cannot_pay_unknown') }}</flux:callout.text>
        </flux:callout>
    @elseif ($balanceCentimes !== null && $balanceCentimes > 0)
        <flux:card class="space-y-4 p-6">
            <div>
                <flux:heading>{{ __('utilities.add_payment') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('utilities.balance') }} : <x-money :centimes="$balanceCentimes" />
                </flux:text>
            </div>

            <form wire:submit="recordPayment" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="payment_date" type="date" :label="__('utilities.payment_date')" required />
                    <flux:input wire:model="amount" :label="__('utilities.amount')" inputmode="decimal" required />
                    <flux:select wire:model="payment_method" :label="__('utilities.payment_method')" required>
                        @foreach ($methods as $value => $label)
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="reference" :label="__('utilities.reference')" />
                    <flux:input wire:model="notes" :label="__('utilities.notes')" />
                </div>

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary" icon="banknotes">
                        {{ __('utilities.record_payment') }}
                    </flux:button>
                </div>
            </form>
        </flux:card>
    @else
        <flux:callout color="green" icon="check-circle">
            <flux:callout.text>{{ __('utilities.bill_already_paid') }}</flux:callout.text>
        </flux:callout>
    @endif

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('utilities.payment_history') }}</flux:heading>

        @if ($payments->isEmpty())
            <flux:card class="p-6">
                <flux:text>{{ __('utilities.no_payments') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('utilities.payment_date') }}</flux:table.column>
                        <flux:table.column>{{ __('utilities.payment_method') }}</flux:table.column>
                        <flux:table.column>{{ __('utilities.reference') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('utilities.amount') }}</flux:table.column>
                        <flux:table.column>{{ __('utilities.status') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('utilities.actions') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($payments as $payment)
                            <flux:table.row :key="$payment->id">
                                <flux:table.cell>{{ $payment->payment_date->translatedFormat('d M Y') }}</flux:table.cell>
                                <flux:table.cell>{{ $payment->payment_method->label() }}</flux:table.cell>

                                <flux:table.cell>
                                    {{ $payment->reference ?: '—' }}
                                    @if ($payment->notes)
                                        <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $payment->notes }}</span>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <x-money :centimes="$payment->amount_centimes" />
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$payment->status->color()">{{ $payment->status->label() }}</flux:badge>

                                    @if ($payment->isVoid())
                                        <span class="mt-1 block text-xs text-zinc-500 dark:text-zinc-400">
                                            {{ __('utilities.voided_on') }} {{ $payment->voided_at?->translatedFormat('d M Y') }}
                                            @if ($payment->void_reason)
                                                · {{ $payment->void_reason }}
                                            @endif
                                        </span>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    @if (! $payment->isVoid())
                                        <flux:button
                                            wire:click="startVoiding({{ $payment->id }})"
                                            size="sm"
                                            variant="ghost"
                                            icon="x-circle"
                                            :tooltip="__('utilities.void_payment')"
                                        />
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        @endif

        @if ($voidingPaymentId !== null)
            <flux:card class="space-y-4 p-6">
                <flux:heading>{{ __('utilities.void_payment') }}</flux:heading>

                <form wire:submit="voidPayment" class="space-y-4">
                    <flux:input
                        wire:model="void_reason"
                        :label="__('utilities.void_reason')"
                        :placeholder="__('utilities.void_reason_placeholder')"
                        required
                    />

                    <div class="flex justify-end gap-2">
                        <flux:button wire:click="cancelVoiding" variant="ghost">
                            {{ __('utilities.cancel') }}
                        </flux:button>
                        <flux:button type="submit" variant="danger" icon="x-circle">
                            {{ __('utilities.confirm_void') }}
                        </flux:button>
                    </div>
                </form>
            </flux:card>
        @endif
    </div>

    <x-documents-panel
        :documents="$bill->documents"
        :create-url="route('documents.create', ['bill' => $bill->id, 'category' => $bill->utility_type->value === 'water' ? 'water_invoice' : 'electricity_invoice'])"
    />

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
                            <div>
                                <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $log->label() }}</span>

                                @if (isset($log->metadata['amount_centimes']))
                                    <x-money :centimes="$log->metadata['amount_centimes']" class="ml-2 text-sm" />
                                @endif

                                @if (isset($log->metadata['reason']))
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $log->metadata['reason'] }}</span>
                                @endif
                            </div>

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
