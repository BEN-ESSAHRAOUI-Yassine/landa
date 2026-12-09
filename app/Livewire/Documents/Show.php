<?php

namespace App\Livewire\Documents;

use App\Models\AuditLog;
use App\Models\Document;
use App\Services\DocumentStorage;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class Show extends Component
{
    public Document $document;

    public function mount(Document $document): void
    {
        $this->document = $document;
        $this->loadRelations();
    }

    public function delete(DocumentStorage $storage): void
    {
        AuditLog::record('document.deleted', $this->document, null, [
            'filename' => $this->document->original_filename,
            'category' => $this->document->category->value,
        ]);

        $storage->delete($this->document);

        Flux::toast(__('documents.document_deleted'));

        $this->redirect(route('documents.index'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.documents.show', [
            'auditLogs' => $this->auditLogs(),
        ]);
    }

    /**
     * @return Collection<int, AuditLog>
     */
    private function auditLogs(): Collection
    {
        return AuditLog::query()
            ->where('auditable_type', Document::class)
            ->where('auditable_id', $this->document->id)
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();
    }

    private function loadRelations(): void
    {
        $this->document->load([
            'property',
            'unit.property',
            'tenant',
            'rentalContract.unit.property',
            'rentalContract.tenant',
            'rentCharge.contract.unit.property',
            'rentPayment.charge.contract.unit.property',
            'utilityBill.property',
            'utilityBill.unit.property',
            'utilityPayment.bill.property',
            'utilityPayment.bill.unit.property',
            'expense',
            'meterReading.meter',
        ]);
    }
}
