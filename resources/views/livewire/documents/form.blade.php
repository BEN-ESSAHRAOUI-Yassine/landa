<div class="max-w-4xl space-y-6">
    <div>
        <flux:button :href="$documentId !== null ? route('documents.show', $documentId) : route('documents.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
            {{ __('documents.back') }}
        </flux:button>

        <flux:heading size="xl" class="mt-3">
            {{ $documentId !== null ? __('documents.edit_document') : __('documents.upload_document') }}
        </flux:heading>
        <flux:text class="mt-1">{{ __('documents.upload_description') }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5">
        <flux:card class="space-y-5 p-6">
            @if ($existingFilename !== '')
                <flux:callout color="zinc" icon="document">
                    <flux:callout.text>
                        {{ __('documents.current_file', ['name' => $existingFilename]) }}
                    </flux:callout.text>
                </flux:callout>
            @endif

            <flux:input
                wire:model="file"
                type="file"
                :label="__('documents.file')"
                :description="__('documents.file_hint', ['max' => $maxKilobytes, 'types' => $allowedExtensions])"
                accept=".pdf,.jpg,.jpeg,.png,.webp"
                required
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="category" :label="__('documents.category')" required>
                    <flux:select.option value="">{{ __('documents.choose_category') }}</flux:select.option>
                    @foreach ($categories as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="description" :label="__('documents.description_label')" :description="__('documents.description_hint')" />
            </div>
        </flux:card>

        <flux:card class="space-y-5 p-6">
            <div>
                <flux:heading>{{ __('documents.links') }}</flux:heading>
                <flux:text class="mt-1">{{ __('documents.links_hint') }}</flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="propertyId" :label="__('documents.property')">
                    <flux:select.option value="">{{ __('documents.no_property') }}</flux:select.option>
                    @foreach ($properties as $property)
                        <flux:select.option :value="(string) $property->id">{{ $property->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="unitId" :label="__('documents.unit')">
                    <flux:select.option value="">{{ __('documents.no_unit') }}</flux:select.option>
                    @foreach ($units as $unit)
                        <flux:select.option :value="(string) $unit->id">{{ $unit->property->name }} · {{ $unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="linkType" :label="__('documents.link_type')">
                    <flux:select.option value="">{{ __('documents.no_link') }}</flux:select.option>
                    @foreach ($linkTypes as $value => $model)
                        <flux:select.option :value="$value">{{ __('documents.link_types.'.$value) }}</flux:select.option>
                    @endforeach
                </flux:select>

                @if ($linkType !== '')
                    <flux:select wire:model.live="linkId" :label="__('documents.linked_record')">
                        <flux:select.option value="">{{ __('documents.choose_record') }}</flux:select.option>
                        @foreach ($linkOptions as $value => $label)
                            <flux:select.option :value="(string) $value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif
            </div>
        </flux:card>

        <div class="flex items-center justify-end gap-2">
            <flux:button :href="$documentId !== null ? route('documents.show', $documentId) : route('documents.index')" wire:navigate variant="ghost">
                {{ __('documents.cancel') }}
            </flux:button>

            <flux:button type="submit" variant="primary">
                {{ __('documents.save') }}
            </flux:button>
        </div>
    </form>
</div>
