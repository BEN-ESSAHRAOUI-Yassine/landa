<?php

namespace App\Livewire\Utilities\Meters;

use App\Enums\UtilityMeterStatus;
use App\Models\AuditLog;
use App\Models\MeterReading;
use App\Models\UtilityMeter;
use App\Services\MeterConsumption;
use App\Services\MeterReadingRecorder;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Show extends Component
{
    public UtilityMeter $meter;

    public string $reading_date = '';

    public string $reading_value = '';

    public string $notes = '';

    public ?int $correctingReadingId = null;

    public string $correction_value = '';

    public string $correction_notes = '';

    public function mount(UtilityMeter $meter): void
    {
        $this->meter = $meter;
        $this->reading_date = today()->toDateString();
        $this->loadRelations();
    }

    public function recordReading(MeterReadingRecorder $recorder): void
    {
        $this->validate([
            'reading_date' => ['required', 'date'],
            'reading_value' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $recorder->record($this->meter, [
                'reading_date' => $this->reading_date,
                'reading_value' => $this->reading_value,
                'notes' => $this->notes !== '' ? $this->notes : null,
            ]);
        } catch (ValidationException $exception) {
            $this->addServiceErrors($exception);

            return;
        }

        $this->reset('reading_value', 'notes');
        $this->reading_date = today()->toDateString();
        $this->refreshMeter();

        Flux::toast(__('utilities.reading_recorded'));
    }

    public function startCorrecting(int $readingId): void
    {
        $reading = $this->meter->readings()->findOrFail($readingId);

        $this->correctingReadingId = $reading->id;
        $this->correction_value = (string) $reading->reading_value;
        $this->correction_notes = $reading->notes ?? '';
        $this->resetErrorBag(['correction_value', 'correction_notes']);
    }

    public function cancelCorrecting(): void
    {
        $this->reset('correctingReadingId', 'correction_value', 'correction_notes');
        $this->resetErrorBag(['correction_value', 'correction_notes']);
    }

    public function correctReading(MeterReadingRecorder $recorder): void
    {
        if ($this->correctingReadingId === null) {
            return;
        }

        $this->validate([
            'correction_value' => ['required', 'string', 'max:30'],
            'correction_notes' => ['nullable', 'string', 'max:1000'],
        ], attributes: [
            'correction_value' => __('utilities.reading_value'),
            'correction_notes' => __('utilities.notes'),
        ]);

        $reading = $this->meter->readings()->findOrFail($this->correctingReadingId);

        try {
            $recorder->correct($reading, [
                'reading_value' => $this->correction_value,
                'notes' => $this->correction_notes !== '' ? $this->correction_notes : null,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $target = match ($field) {
                    'reading_value' => 'correction_value',
                    'notes' => 'correction_notes',
                    default => 'correction_'.$field,
                };

                foreach ($messages as $message) {
                    $this->addError($target, $message);
                }
            }

            return;
        }

        $this->reset('correctingReadingId', 'correction_value', 'correction_notes');
        $this->refreshMeter();

        Flux::toast(__('utilities.reading_corrected'));
    }

    public function toggleStatus(): void
    {
        $this->meter->forceFill([
            'status' => $this->meter->status === UtilityMeterStatus::Active
                ? UtilityMeterStatus::Inactive
                : UtilityMeterStatus::Active,
        ])->save();

        $this->refreshMeter();

        Flux::toast($this->meter->isActive()
            ? __('utilities.meter_activated')
            : __('utilities.meter_deactivated'));
    }

    public function render(): View
    {
        $ascending = $this->meter->readings()
            ->oldest('reading_date')
            ->oldest('id')
            ->get();

        $previous = null;
        $rows = [];

        foreach ($ascending as $reading) {
            $rows[] = [
                'reading' => $reading,
                'previous' => $previous,
                'consumption' => $previous === null
                    ? null
                    : round($reading->reading_value - $previous->reading_value, 3),
            ];

            $previous = $reading;
        }

        $readings = $this->meter->readings()
            ->latest('reading_date')
            ->latest('id')
            ->get();

        $consumption = app(MeterConsumption::class);
        $series = $consumption->monthly($this->meter);

        return view('livewire.utilities.meters.show', [
            'readingRows' => array_reverse($rows),
            'series' => $series,
            'chartMax' => $consumption->max($series),
            'totalConsumption' => $consumption->total($this->meter),
            'bills' => $this->meter->bills()->latest('due_date')->limit(10)->get(),
            'auditLogs' => $this->auditLogs($readings->modelKeys()),
        ]);
    }

    /**
     * @param  array<int, int|string>  $readingIds
     * @return Collection<int, AuditLog>
     */
    private function auditLogs(array $readingIds): Collection
    {
        return AuditLog::query()
            ->where('auditable_type', MeterReading::class)
            ->whereIn('auditable_id', $readingIds)
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();
    }

    private function refreshMeter(): void
    {
        $this->meter->refresh();
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->meter->load(['property', 'units.property']);
    }

    private function addServiceErrors(ValidationException $exception): void
    {
        foreach ($exception->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $this->addError($field, $message);
            }
        }
    }
}
