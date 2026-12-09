<?php

namespace App\Livewire\Documents;

use App\Enums\DocumentCategory;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Property;
use App\Services\DocumentStorage;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $property = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'property');
        $this->resetPage();
    }

    public function delete(int $documentId, DocumentStorage $storage): void
    {
        $document = Document::query()->findOrFail($documentId);

        AuditLog::record('document.deleted', $document, null, [
            'filename' => $document->original_filename,
            'category' => $document->category->value,
        ]);

        $storage->delete($document);

        Flux::toast(__('documents.document_deleted'));
    }

    public function render(): View
    {
        $base = $this->filteredQuery();

        $documents = (clone $base)
            ->with($this->relations())
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.documents.index', [
            'documents' => $documents,
            'categories' => DocumentCategory::options(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'totalCount' => (clone $base)->count(),
            'totalSize' => (int) (clone $base)->sum('size_bytes'),
            'hasFilters' => $this->search !== '' || $this->category !== '' || $this->property !== '',
        ]);
    }

    /**
     * @return Builder<Document>
     */
    private function filteredQuery(): Builder
    {
        return Document::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('original_filename', 'like', $needle)
                        ->orWhere('description', 'like', $needle)
                        ->orWhereHas('property', fn (Builder $query) => $query
                            ->where('name', 'like', $needle))
                        ->orWhereHas('tenant', fn (Builder $query) => $query
                            ->where('full_name', 'like', $needle));
                });
            })
            ->when(DocumentCategory::tryFrom($this->category) !== null, fn (Builder $query) => $query
                ->where('category', $this->category))
            ->when(ctype_digit($this->property), fn (Builder $query) => $query
                ->where('property_id', (int) $this->property));
    }

    /**
     * @return array<int, string>
     */
    private function relations(): array
    {
        return [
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
        ];
    }
}
