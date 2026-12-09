<x-layouts::app>
    <div class="space-y-6">
        <div>
            <flux:heading size="xl">{{ __('exports.title') }}</flux:heading>
            <flux:text class="mt-1 max-w-3xl">{{ __('exports.description') }}</flux:text>
        </div>

        <flux:callout color="zinc" icon="shield-check"><flux:callout.text>{{ __('exports.security_hint') }}</flux:callout.text></flux:callout>

        @if ($errors->any())
            <flux:callout color="red" icon="exclamation-triangle"><flux:callout.text>{{ $errors->first() }}</flux:callout.text></flux:callout>
        @endif

        <flux:card class="space-y-4 p-6">
            <div>
                <flux:heading>{{ __('exports.data_exports') }}</flux:heading>
                <flux:text class="mt-1">{{ __('exports.data_exports_hint') }}</flux:text>
            </div>
            <form method="GET" action="{{ route('exports.download') }}" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <flux:select name="format" :label="__('exports.format')" required>
                        <flux:select.option value="xlsx">Excel (.xlsx)</flux:select.option>
                        <flux:select.option value="csv">CSV</flux:select.option>
                    </flux:select>
                    <flux:select name="dataset" :label="__('exports.dataset')" required>
                        @foreach ($datasets as $value => $label)
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input name="from" type="date" :label="__('exports.from')" />
                    <flux:input name="to" type="date" :label="__('exports.to')" />
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <flux:select name="property" :label="__('exports.property')">
                        <flux:select.option value="">{{ __('exports.all_properties') }}</flux:select.option>
                        @foreach ($properties as $property)
                            <flux:select.option :value="(string) $property->id">{{ $property->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div class="flex items-end"><flux:button type="submit" variant="primary" icon="arrow-down-tray">{{ __('exports.download') }}</flux:button></div>
                </div>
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
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input name="from" type="date" :label="__('exports.from')" />
                    <flux:input name="to" type="date" :label="__('exports.to')" />
                    <flux:select name="property" :label="__('exports.property')">
                        <flux:select.option value="">{{ __('exports.all_properties') }}</flux:select.option>
                        @foreach ($properties as $property)
                            <flux:select.option :value="(string) $property->id">{{ $property->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <flux:select name="tenant" :label="__('exports.tenant')" :description="__('exports.tenant_hint')">
                        <flux:select.option value="">{{ __('exports.choose_tenant') }}</flux:select.option>
                        @foreach ($tenants as $tenant)
                            <flux:select.option :value="(string) $tenant->id">{{ $tenant->full_name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div class="flex items-end"><flux:button type="submit" variant="primary" icon="document-arrow-down">{{ __('exports.download') }}</flux:button></div>
                </div>
                <flux:text class="text-xs">{{ __('exports.period_hint') }}</flux:text>
            </form>
        </flux:card>
    </div>
</x-layouts::app>