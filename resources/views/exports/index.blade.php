<x-layouts::app>
    <div class="space-y-6">
        <div>
            <flux:heading size="xl">{{ __('exports.title') }}</flux:heading>
            <flux:text class="mt-1 max-w-3xl">{{ __('exports.description') }}</flux:text>
        </div>

        <flux:callout color="zinc" icon="shield-check">
            <flux:callout.text>{{ __('exports.security_hint') }}</flux:callout.text>
        </flux:callout>

        @if ($errors->any())
            <flux:callout color="red" icon="exclamation-triangle">
                <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
            </flux:callout>
        @endif

        <flux:card class="space-y-4 p-6">
            <div>
                <flux:heading>{{ __('exports.data_exports') }}</flux:heading>
                <flux:text class="mt-1">{{ __('exports.data_exports_hint') }}</flux:text>
            </div>

            <form method="GET" action="{{ route('exports.download') }}" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <flux:select name="format" :label="__('exports.format')" required>
                        <flux:select.option value="xlsx" :selected="request('format', 'xlsx') === 'xlsx'">Excel (.xlsx)</flux:select.option>
                        <flux:select.option value="csv" :selected="request('format') === 'csv'">CSV</flux:select.option>
                    </flux:select>

                    <flux:select name="dataset" :label="__('exports.dataset')" required>
                        @foreach ($datasets as $value => $label)
                            <flux:select.option :value="$value" :selected="request('dataset') === $value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:input name="from" type="date" :label="__('exports.from')" :value="request('from')" />
                    <flux:input name="to" type="date" :label="__('exports.to')" :value="request('to')" />
                </div>

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <flux:select name="property" :label="__('exports.property')">
                        <flux:select.option value="">{{ __('exports.all_properties') }}</flux:select.option>
                        @foreach ($properties as $property)
                            <flux:select.option :value="(string) $property->id" :selected="request('property') === (string) $property->id">{{ $property->name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select name="category" :label="__('exports.category')">
                        <flux:select.option value="">{{ __('exports.all_categories') }}</flux:select.option>
                        @foreach ($categories as $category)
                            <flux:select.option :value="(string) $category->id" :selected="request('category') === (string) $category->id">{{ $category->name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select name="utility_type" :label="__('exports.utility_type')">
                        <flux:select.option value="">{{ __('exports.all_utilities') }}</flux:select.option>
                        @foreach ($utilityTypes as $value => $label)
                            <flux:select.option :value="$value" :selected="request('utility_type') === $value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <div class="flex items-end">
                        <flux:button type="submit" variant="primary" icon="arrow-down-tray">
                            {{ __('exports.download') }}
                        </flux:button>
                    </div>
                </div>

                <flux:text class="text-xs">{{ __('exports.period_hint') }}</flux:text>
            </form>
        </flux:card>

        <flux:card class="space-y-4 p-6">
            <div>
                <flux:heading>{{ __('exports.pdf_reports') }}</flux:heading>
                <flux:text class="mt-1">{{ __('exports.pdf_reports_hint') }}</flux:text>
            </div>

            <form method="GET" action="{{ route('exports.download') }}" class="space-y-4">
                <input type="hidden" name="format" value="pdf">

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <flux:select name="report" :label="__('exports.report')" required>
                        @foreach ($reports as $value => $label)
                            <flux:select.option :value="$value" :selected="request('report') === $value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:input name="from" type="date" :label="__('exports.from')" :value="request('from')" />
                    <flux:input name="to" type="date" :label="__('exports.to')" :value="request('to')" />

                    <flux:select name="property" :label="__('exports.property')">
                        <flux:select.option value="">{{ __('exports.all_properties') }}</flux:select.option>
                        @foreach ($properties as $property)
                            <flux:select.option :value="(string) $property->id" :selected="request('property') === (string) $property->id">{{ $property->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <flux:select name="category" :label="__('exports.category')">
                        <flux:select.option value="">{{ __('exports.all_categories') }}</flux:select.option>
                        @foreach ($categories as $category)
                            <flux:select.option :value="(string) $category->id" :selected="request('category') === (string) $category->id">{{ $category->name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select name="utility_type" :label="__('exports.utility_type')">
                        <flux:select.option value="">{{ __('exports.all_utilities') }}</flux:select.option>
                        @foreach ($utilityTypes as $value => $label)
                            <flux:select.option :value="$value" :selected="request('utility_type') === $value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select name="tenant" :label="__('exports.tenant')" :description="__('exports.tenant_hint')">
                        <flux:select.option value="">{{ __('exports.choose_tenant') }}</flux:select.option>
                        @foreach ($tenants as $tenant)
                            <flux:select.option :value="(string) $tenant->id" :selected="request('tenant') === (string) $tenant->id">{{ $tenant->full_name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select name="payment" :label="__('exports.payment')" :description="__('exports.receipt_hint')">
                        <flux:select.option value="">{{ __('exports.choose_payment') }}</flux:select.option>
                        @foreach ($payments as $payment)
                            <flux:select.option :value="(string) $payment->id" :selected="request('payment') === (string) $payment->id">
                                {{ $payment->payment_date->translatedFormat('d/m/Y') }} · {{ $payment->charge->contract->tenant->full_name }} · {{ \App\Support\Money::fromCentimes($payment->amount_centimes)->format() }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="flex items-end justify-between gap-3">
                    <flux:text class="text-xs">{{ __('exports.period_hint') }}</flux:text>

                    <flux:button type="submit" variant="primary" icon="document-arrow-down">
                        {{ __('exports.download') }}
                    </flux:button>
                </div>
            </form>
        </flux:card>
    </div>
</x-layouts::app>