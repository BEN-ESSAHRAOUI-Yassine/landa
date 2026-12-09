<?php

namespace App\Livewire\Backups;

use App\Services\Backup\BackupService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;
use Throwable;

class Index extends Component
{
    use WithFileUploads;

    public mixed $upload = null;

    public function createBackup(BackupService $service): void
    {
        try {
            $backup = $service->create();
        } catch (RuntimeException $exception) {
            Flux::toast($exception->getMessage(), variant: 'danger');

            return;
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(__('backups.operation_failed'), variant: 'danger');

            return;
        }

        Flux::toast(__('backups.created', ['name' => $backup->filename]));
    }

    public function restoreExisting(string $filename, BackupService $service): void
    {
        try {
            $result = $service->restore($filename, true);
        } catch (RuntimeException $exception) {
            Flux::toast($exception->getMessage(), variant: 'danger');

            return;
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(__('backups.operation_failed'), variant: 'danger');

            return;
        }

        Flux::toast(__('backups.restored', ['name' => $result->safetyBackup]));

        $this->redirect(route('backups.index'), navigate: true);
    }

    public function restoreUpload(BackupService $service): void
    {
        $this->validate([
            'upload' => [
                'required',
                File::types(['zip'])->max((int) config('property.backups.max_upload_kilobytes')),
            ],
        ]);

        if (! $this->upload instanceof UploadedFile) {
            return;
        }

        try {
            $result = $service->restoreUploaded(
                $this->upload->getRealPath(),
                $this->upload->getClientOriginalName(),
                true,
            );
        } catch (RuntimeException $exception) {
            Flux::toast($exception->getMessage(), variant: 'danger');

            return;
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(__('backups.operation_failed'), variant: 'danger');

            return;
        }

        $this->reset('upload');

        Flux::toast(__('backups.restored', ['name' => $result->safetyBackup]));

        $this->redirect(route('backups.index'), navigate: true);
    }

    public function deleteBackup(string $filename, BackupService $service): void
    {
        try {
            $service->delete($filename);
        } catch (RuntimeException $exception) {
            Flux::toast($exception->getMessage(), variant: 'danger');

            return;
        } catch (Throwable $exception) {
            report($exception);
            Flux::toast(__('backups.operation_failed'), variant: 'danger');

            return;
        }

        Flux::toast(__('backups.deleted'));
    }

    public function render(BackupService $service): View
    {
        return view('livewire.backups.index', [
            'backups' => $service->entries(),
            'backupDirectory' => trim((string) config('property.backups.path', 'backups'), '/'),
            'maxUploadKilobytes' => (int) config('property.backups.max_upload_kilobytes'),
        ]);
    }
}
