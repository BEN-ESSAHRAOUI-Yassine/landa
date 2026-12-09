<div class="space-y-6">
    <div>
        <flux:heading size="xl">{{ __('backups.title') }}</flux:heading>
        <flux:text class="mt-1 max-w-3xl">{{ __('backups.description') }}</flux:text>
    </div>

    <flux:callout color="zinc" icon="circle-stack">
        <flux:callout.text>
            {{ __('backups.storage_hint', ['path' => $backupDirectory]) }}
        </flux:callout.text>
    </flux:callout>

    <div class="grid gap-4 xl:grid-cols-2">
        <flux:card class="space-y-4 p-6">
            <div>
                <flux:heading>{{ __('backups.create_heading') }}</flux:heading>
                <flux:text class="mt-1">{{ __('backups.create_hint') }}</flux:text>
            </div>

            <flux:button wire:click="createBackup" wire:loading.attr="disabled" icon="archive-box-arrow-down" variant="primary">
                {{ __('backups.create_action') }}
            </flux:button>
        </flux:card>

        <flux:card class="space-y-4 p-6">
            <div>
                <flux:heading>{{ __('backups.restore_upload_heading') }}</flux:heading>
                <flux:text class="mt-1">{{ __('backups.restore_upload_hint', ['max' => $maxUploadKilobytes]) }}</flux:text>
            </div>

            <flux:input
                wire:model="upload"
                type="file"
                accept=".zip,application/zip"
                :label="__('backups.archive_file')"
            />

            <flux:button
                wire:click="restoreUpload"
                wire:confirm="{{ __('backups.restore_confirm') }}"
                wire:loading.attr="disabled"
                icon="arrow-path"
                variant="danger"
            >
                {{ __('backups.restore_action') }}
            </flux:button>
        </flux:card>
    </div>

    <section class="space-y-3">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="lg">{{ __('backups.existing_heading') }}</flux:heading>
                <flux:text class="mt-1">{{ __('backups.existing_hint') }}</flux:text>
            </div>
        </div>

        @if (count($backups) === 0)
            <flux:card class="p-8">
                <div class="flex flex-col items-start gap-4">
                    <div class="rounded-lg bg-zinc-100 p-3 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                        <flux:icon.circle-stack class="size-6" />
                    </div>

                    <div>
                        <flux:heading>{{ __('backups.no_backups') }}</flux:heading>
                        <flux:text class="mt-1">{{ __('backups.no_backups_hint') }}</flux:text>
                    </div>
                </div>
            </flux:card>
        @else
            <flux:card class="p-0">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('backups.filename') }}</flux:table.column>
                        <flux:table.column>{{ __('backups.created_at') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('backups.size') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('backups.actions') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($backups as $backup)
                            <flux:table.row :key="$backup->filename">
                                <flux:table.cell>
                                    <span class="font-medium text-zinc-900 dark:text-white">{{ $backup->filename }}</span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="text-sm text-zinc-700 dark:text-zinc-200">{{ $backup->createdAt->translatedFormat('d M Y H:i') }}</span>
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <span class="text-sm text-zinc-700 dark:text-zinc-200">{{ $backup->sizeForHumans() }}</span>
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex justify-end gap-1">
                                        <flux:button
                                            :href="route('backups.download', $backup->filename)"
                                            size="sm"
                                            variant="ghost"
                                            icon="arrow-down-tray"
                                            :tooltip="__('backups.download')"
                                        />

                                        <flux:button
                                            wire:click="restoreExisting('{{ $backup->filename }}')"
                                            wire:confirm="{{ __('backups.restore_confirm') }}"
                                            size="sm"
                                            variant="ghost"
                                            icon="arrow-path"
                                            :tooltip="__('backups.restore_action')"
                                        />

                                        <flux:button
                                            wire:click="deleteBackup('{{ $backup->filename }}')"
                                            wire:confirm="{{ __('backups.delete_confirm') }}"
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            :tooltip="__('backups.delete')"
                                        />
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        @endif
    </section>

    <flux:callout color="amber" icon="exclamation-triangle">
        <flux:callout.text>{{ __('backups.offsite_warning') }}</flux:callout.text>
    </flux:callout>
</div>