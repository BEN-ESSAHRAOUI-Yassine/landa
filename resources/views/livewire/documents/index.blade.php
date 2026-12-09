<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('documents.title') }}</flux:heading>
            <flux:text class="mt-1">{{ __('documents.description') }}</flux:text>
        </div>

        <flux:button :href="route('documents.create')" wire:navigate icon="arrow-up-tray" variant="primary">
            {{ __('documents.upload') }}
        </flux:button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('documents.total_documents') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ $totalCount }}</flux:heading>
            <flux:text class="mt-1 text-xs">{{ trans_choice('documents.document_count', $totalCount, ['count' => $totalCount]) }}</flux:text>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('documents.total_size') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ \App\Models\Document::formatBytes($totalSize) }}</flux:heading>
            <flux:text class="mt-1 text-xs">{{ __('documents.private_storage_hint') }}</flux:text>
        </flux:card>

        <flux:card class="p-5">
            <flux:text class="text-xs uppercase tracking-wide">{{ __('documents.categories') }}</flux:text>
            <flux:heading size="lg" class="mt-1">{{ count($categories) }}</flux:heading>
            <flux:text class="mt-1 text-xs">{{ __('documents.categories_hint') }}</flux:text>
        </flux:card>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :placeholder="__('documents.search_placeholder')"
            icon="magnifying-glass"
            class="sm:max-w-xs"
        />

        <flux:select wire:model.live="category" class="sm:max-w-56" aria-label="{{ __('documents.category') }}">
            <flux:select.option value="">{{ __('documents.all_categories') }}</flux:select.option>
            @foreach ($categories as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="property" class="sm:max-w-56" aria-label="{{ __('documents.property') }}">
            <flux:select.option value="">{{ __('documents.all_properties') }}</flux:select.option>
            @foreach ($properties as $option)
                <flux:select.option :value="(string) $option->id">{{ $option->name }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($hasFilters)
            <flux:button wire:click="clearFilters" icon="x-mark" variant="ghost">
                {{ __('documents.reset') }}
            </flux:button>
        @endif
    </div>

    @if ($documents->isEmpty())
        <flux:card class="p-8">
            <div class="flex flex-col items-start gap-4">
                <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon.folder-open class="size-6" />
                </div>

                <div>
                    <flux:heading>{{ $hasFilters ? __('documents.no_results') : __('documents.no_documents') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('documents.no_documents_description') }}</flux:text>
                </div>

                @if (! $hasFilters)
                    <flux:button :href="route('documents.create')" wire:navigate icon="arrow-up-tray" variant="primary">
                        {{ __('documents.upload') }}
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="p-0">
            <flux:table :paginate="$documents">
                <flux:table.columns>
                    <flux:table.column>{{ __('documents.document') }}</flux:table.column>
                    <flux:table.column>{{ __('documents.category') }}</flux:table.column>
                    <flux:table.column>{{ __('documents.linked_to') }}</flux:table.column>
                    <flux:table.column>{{ __('documents.uploaded_at') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('documents.size') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('documents.actions') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($documents as $document)
                        <flux:table.row :key="$document->id">
                            <flux:table.cell>
                                <a href="{{ route('documents.show', $document) }}" wire:navigate class="flex items-start gap-2 font-medium text-zinc-900 hover:underline dark:text-white">
                                    <flux:icon :icon="$document->category->icon()" class="mt-0.5 size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />

                                    <span>
                                        {{ $document->original_filename }}

                                        @if ($document->description)
                                            <span class="mt-0.5 block max-w-xs truncate text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $document->description }}</span>
                                        @endif
                                    </span>
                                </a>
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" color="zinc">{{ $document->category->label() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell>
                                <span class="text-sm text-zinc-700 dark:text-zinc-200">
                                    {{ $document->property?->name ?? $document->unit?->property?->name ?? '—' }}
                                </span>

                                @if ($document->linkedRecordLabel() !== null)
                                    <span class="mt-0.5 block max-w-xs truncate text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $document->linkedRecordLabel() }}
                                    </span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>
                                <span class="text-sm text-zinc-700 dark:text-zinc-200">{{ $document->uploaded_at->translatedFormat('d M Y') }}</span>
                                <span class="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">{{ $document->uploaded_at->format('H:i') }}</span>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <span class="text-sm text-zinc-700 dark:text-zinc-200">{{ $document->sizeForHumans() }}</span>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button :href="route('documents.show', $document)" wire:navigate size="sm" variant="ghost" icon="eye" :tooltip="__('documents.view')" />
                                    <flux:button :href="route('documents.download', $document)" size="sm" variant="ghost" icon="arrow-down-tray" :tooltip="__('documents.download')" />

                                    <flux:button
                                        wire:click="delete({{ $document->id }})"
                                        wire:confirm="{{ __('documents.delete_confirm') }}"
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        :tooltip="__('documents.delete')"
                                    />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif
</div>
