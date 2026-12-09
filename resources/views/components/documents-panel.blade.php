@props([
    'documents',
    'createUrl',
    'title' => null,
    'empty' => null,
])

<div {{ $attributes->class('space-y-3') }}>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="lg">{{ $title ?? __('documents.attached_documents') }}</flux:heading>
            <flux:text class="mt-1">{{ $empty ?? __('documents.attached_documents_hint') }}</flux:text>
        </div>

        <flux:button :href="$createUrl" wire:navigate size="sm" icon="arrow-up-tray" variant="ghost">
            {{ __('documents.upload') }}
        </flux:button>
    </div>

    @if ($documents->isEmpty())
        <flux:card class="p-6">
            <flux:text>{{ __('documents.no_attached_documents') }}</flux:text>
        </flux:card>
    @else
        <flux:card class="p-0">
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($documents as $document)
                    <li class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ route('documents.show', $document) }}" wire:navigate class="flex items-start gap-3">
                            <flux:icon :icon="$document->category->icon()" class="mt-0.5 size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />

                            <span>
                                <span class="block text-sm font-medium text-zinc-900 dark:text-white">{{ $document->original_filename }}</span>
                                <span class="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $document->category->label() }} · {{ $document->sizeForHumans() }} · {{ $document->uploaded_at->translatedFormat('d M Y') }}
                                </span>
                            </span>
                        </a>

                        <div class="flex gap-1">
                            <flux:button :href="route('documents.download', $document)" size="sm" variant="ghost" icon="arrow-down-tray" :tooltip="__('documents.download')" />

                            @if ($document->isPreviewable())
                                <flux:button :href="route('documents.preview', $document)" target="_blank" size="sm" variant="ghost" icon="eye" :tooltip="__('documents.view')" />
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </flux:card>
    @endif
</div>