<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:button :href="route('documents.index')" wire:navigate size="sm" variant="ghost" icon="arrow-left">
                {{ __('documents.back') }}
            </flux:button>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $document->original_filename }}</flux:heading>
                <flux:badge size="sm" color="zinc">{{ $document->category->label() }}</flux:badge>
            </div>

            <flux:text class="mt-1">
                {{ $document->uploaded_at->translatedFormat('d M Y H:i') }} · {{ $document->sizeForHumans() }}
            </flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('documents.download', $document)" icon="arrow-down-tray">
                {{ __('documents.download') }}
            </flux:button>

            <flux:button :href="route('documents.edit', $document)" wire:navigate icon="pencil-square">
                {{ __('documents.edit') }}
            </flux:button>

            <flux:button wire:click="delete" wire:confirm="{{ __('documents.delete_confirm') }}" variant="ghost" icon="trash">
                {{ __('documents.delete') }}
            </flux:button>
        </div>
    </div>

    @if ($document->isImage())
        <flux:card class="overflow-hidden p-0">
            <img
                src="{{ route('documents.preview', $document) }}"
                alt="{{ $document->original_filename }}"
                class="max-h-[720px] w-full bg-zinc-50 object-contain dark:bg-zinc-900"
            />
        </flux:card>
    @elseif ($document->isPdf())
        <flux:card class="overflow-hidden p-0">
            <iframe
                src="{{ route('documents.preview', $document) }}"
                title="{{ $document->original_filename }}"
                class="h-[720px] w-full bg-zinc-50 dark:bg-zinc-900"
            ></iframe>
        </flux:card>
    @else
        <flux:callout color="zinc" icon="document">
            <flux:callout.text>{{ __('documents.no_preview') }}</flux:callout.text>
        </flux:callout>
    @endif

    <flux:card class="p-6">
        <flux:heading>{{ __('documents.document_details') }}</flux:heading>

        <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('documents.category') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $document->category->label() }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('documents.uploaded_at') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $document->uploaded_at->translatedFormat('d M Y H:i') }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('documents.size') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $document->sizeForHumans() }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('documents.mime_type') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $document->mime_type }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('documents.property') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">
                    @if ($document->property !== null)
                        <a href="{{ route('properties.show', $document->property) }}" wire:navigate class="hover:underline">{{ $document->property->name }}</a>
                    @elseif ($document->unit?->property !== null)
                        <a href="{{ route('properties.show', $document->unit->property) }}" wire:navigate class="hover:underline">{{ $document->unit->property->name }}</a>
                        · {{ $document->unit->name }}
                    @else
                        —
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('documents.linked_record') }}</dt>
                <dd class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $document->linkedRecordLabel() ?? '—' }}</dd>
            </div>

            @if ($document->description)
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ __('documents.description_label') }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-zinc-900 dark:text-white">{{ $document->description }}</dd>
                </div>
            @endif
        </dl>
    </flux:card>

    <div class="space-y-3">
        <flux:heading size="lg">{{ __('documents.audit_trail') }}</flux:heading>

        @if ($auditLogs->isEmpty())
            <flux:card class="p-6">
                <flux:text>{{ __('documents.audit_no_entries') }}</flux:text>
            </flux:card>
        @else
            <flux:card class="p-0">
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($auditLogs as $log)
                        <li class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $log->label() }}</span>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $log->user?->name ?? __('documents.audit_system') }}
                                · {{ $log->created_at?->translatedFormat('d M Y H:i') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </flux:card>
        @endif
    </div>
</div>