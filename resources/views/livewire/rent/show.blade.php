<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('rent.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('common.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">
                    {{ $charge->contract->unit->property->name }} · {{ $charge->contract->unit->name }}
                </flux:heading>

                <flux:badge size="sm" :color="$status->color()">{{ $status->label() }}</flux:badge>

                @if ($balanceCentimes === 0)
                    <flux:badge size="sm" color="green" icon="check-circle">{{ __('rent.paid_in_full') }}</flux:badge>
                @endif
            </div>

            <flux:text class="mt-1">
                {{ $charge->billing_month->translatedFormat('F Y') }}
                · {{ $charge->contract->tenant->full_name }}
            </flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('contracts.show', $charge->contract)" wire:navigate icon="document-text">
                {{ __('rent.contract') }}
            </flux:button>
            <flux:button :href="route('tenants.show', $charge->contract->tenant)" wire:navigate icon="user">
                {{ __('contracts.tenant') }}
            </flux:button>
        </div>
    </div>

    <flux:card class="p-6">
        <flux:heading>{{ __('rent.details') }}</flux:heading>

        <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('rent.period') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $charge->billing_month->translatedFormat('F Y') }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('rent.due_date') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $charge->due_date->translatedFormat('d M Y') }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('rent.expected_amount') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white"><x-money :centimes="$charge->expected_amount_centimes" /></dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('rent.paid_amount') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white"><x-money :centimes="$paidCentimes" /></dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('rent.remaining_balance') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white"><x-money :centimes="$balanceCentimes" /></dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('rent.status') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $status->label() }}</dd>
            </div>

            @if ($charge->notes)
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('rent.notes') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $charge->notes }}</dd>
                </div>
            @endif
        </dl>
    </flux:card>

    @if ($balanceCentimes > 0)
        <flux:card class="space-y-4 p-6">
            <div>
                <flux:heading>{{ __('rent.add_payment') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('rent.remaining_balance') }} : <x-money :centimes="$balanceCentimes" />
                </flux:text>
            </div>

            <form wire:submit="recordPayment" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="payment_date" type="date" :label="__('rent.payment_date')" required />
                    <flux:input wire:model="amount" :label="__('rent.amount')" inputmode="decimal" required />
                    <flux:select wire:model="payment_method" :label="__('rent.payment_method')" required>
                        @foreach ($methods as $value => $label)
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="reference" :label="__('rent.reference')" />
                    <flux:input wire:model="notes" :label="__('rent.notes')" />
                </div>

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary" icon="banknotes">
                        {{ __('rent.record_payment') }}
                    </flux:button>
                </div>
            </form>
        </flux:card>
    @else
        <flux:callout color="green" icon="check-circle">
            <flux:callout.text>{{ __('rent.charge_already_paid') }}</flux:callout.text>
        </flux:callout>
    @endif

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('rent.payment_history') }}</flux:heading>

        @if ($payments->isEmpty())
            <flux:card class="p-6">
                <flux:text>{{ __('rent.no_payments') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('rent.payment_date') }}</flux:table.column>
                        <flux:table.column>{{ __('rent.payment_method') }}</flux:table.column>
                        <flux:table.column>{{ __('rent.reference') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('rent.amount') }}</flux:table.column>
                        <flux:table.column>{{ __('rent.status') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('rent.actions') }}</flux:table.column>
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
                                            {{ __('rent.voided_on') }} {{ $payment->voided_at?->translatedFormat('d M Y') }}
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
                                            :tooltip="__('rent.void_payment')"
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
                <flux:heading>{{ __('rent.void_payment') }}</flux:heading>

                <form wire:submit="voidPayment" class="space-y-4">
                    <flux:input
                        wire:model="void_reason"
                        :label="__('rent.void_reason')"
                        :placeholder="__('rent.void_reason_placeholder')"
                        required
                    />

                    <div class="flex justify-end gap-2">
                        <flux:button wire:click="cancelVoiding" variant="ghost">
                            {{ __('rent.cancel') }}
                        </flux:button>
                        <flux:button type="submit" variant="danger" icon="x-circle">
                            {{ __('rent.confirm_void') }}
                        </flux:button>
                    </div>
                </form>
            </flux:card>
        @endif
    </div>

    <x-documents-panel
        :documents="$charge->documents"
        :create-url="route('documents.create', ['charge' => $charge->id, 'category' => 'rent_receipt'])"
    />

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('rent.audit_trail') }}</flux:heading>

        @if ($auditLogs->isEmpty())
            <flux:card class="p-6">
                <flux:text>{{ __('rent.audit_no_entries') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($auditLogs as $log)
                        <li class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $log->label() }}</span>

                                @if ($log->auditable_type === \App\Models\RentPayment::class && isset($log->metadata['amount_centimes']))
                                    <x-money :centimes="$log->metadata['amount_centimes']" class="ml-2 text-sm" />
                                @endif

                                @if (isset($log->metadata['reason']))
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $log->metadata['reason'] }}</span>
                                @endif
                            </div>

                            <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $log->user?->name ?? __('rent.audit_system') }}
                                · {{ $log->created_at?->translatedFormat('d M Y H:i') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </flux:card>
        @endif
    </div>
</div>
