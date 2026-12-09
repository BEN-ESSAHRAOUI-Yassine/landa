<?php

use App\Enums\DocumentCategory;
use App\Livewire\Documents\Form;
use App\Livewire\Documents\Index;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    Storage::fake('local');
    config()->set('property.documents.disk', 'local');
});

function documentWithFile(
    string $name = 'invoice.pdf',
    string $mime = 'application/pdf',
    string $contents = '%PDF-1.4 fake content',
    ?DocumentCategory $category = null,
): Document {
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $stored = Str::uuid()->toString().'.'.$extension;
    $path = 'documents/'.$stored;

    Storage::disk('local')->put($path, $contents);

    return Document::factory()->create([
        'original_filename' => $name,
        'stored_filename' => $stored,
        'mime_type' => $mime,
        'size_bytes' => strlen($contents),
        'disk' => 'local',
        'path' => $path,
        'category' => $category ?? DocumentCategory::Other,
    ]);
}

test('an owner can upload a document and its metadata is stored safely', function () {
    $file = UploadedFile::fake()->create('Contrat signé.pdf', 120, 'application/pdf');

    Livewire::test(Form::class)
        ->set('file', $file)
        ->set('category', DocumentCategory::Contract->value)
        ->set('description', 'Signed lease')
        ->call('save')
        ->assertHasNoErrors();

    $document = Document::firstOrFail();

    expect($document->original_filename)->toBe('Contrat signé.pdf')
        ->and($document->category)->toBe(DocumentCategory::Contract)
        ->and($document->mime_type)->toBe('application/pdf')
        ->and($document->size_bytes)->toBeGreaterThan(0)
        ->and($document->disk)->toBe('local')
        ->and($document->stored_filename)->toMatch('/^[0-9a-f-]{36}\.pdf$/')
        ->and($document->stored_filename)->not->toContain('Contrat')
        ->and($document->uploaded_at)->not->toBeNull();

    Storage::disk('local')->assertExists($document->path);

    expect(AuditLog::query()->where('action', 'document.created')->exists())->toBeTrue();
});

test('a document can be linked to a record and derives its location', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();
    $tenant = Tenant::factory()->create();
    $contract = RentalContract::factory()->for($unit)->for($tenant)->create();

    Livewire::test(Form::class)
        ->set('file', UploadedFile::fake()->create('lease.pdf', 50, 'application/pdf'))
        ->set('category', DocumentCategory::Contract->value)
        ->set('linkType', 'contract')
        ->set('linkId', (string) $contract->id)
        ->call('save')
        ->assertHasNoErrors();

    $document = Document::firstOrFail();

    expect($document->rental_contract_id)->toBe($contract->id)
        ->and($document->property_id)->toBe($property->id)
        ->and($document->unit_id)->toBe($unit->id);
});

test('a document can be linked to an expense and prefilled from the expense page', function () {
    $expense = Expense::factory()->create();

    $this->get(route('documents.create', ['expense' => $expense->id]))
        ->assertOk()
        ->assertSee($expense->description, false);

    Livewire::test(Form::class)
        ->set('file', UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf'))
        ->set('category', DocumentCategory::ExpenseReceipt->value)
        ->set('linkType', 'expense')
        ->set('linkId', (string) $expense->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Document::firstOrFail()->expense_id)->toBe($expense->id);
});

test('an invalid file type is rejected', function () {
    Livewire::test(Form::class)
        ->set('file', UploadedFile::fake()->create('malware.php', 10, 'text/x-php'))
        ->set('category', DocumentCategory::Other->value)
        ->call('save')
        ->assertHasErrors(['file']);

    expect(Document::count())->toBe(0);
});

test('an oversized file is rejected', function () {
    config()->set('property.documents.max_kilobytes', 1);

    Livewire::test(Form::class)
        ->set('file', UploadedFile::fake()->create('big.pdf', 2, 'application/pdf'))
        ->set('category', DocumentCategory::Other->value)
        ->call('save')
        ->assertHasErrors(['file']);

    expect(Document::count())->toBe(0);
});

test('a document can be downloaded and previewed by the owner', function () {
    $document = documentWithFile();

    $this->get(route('documents.download', $document))
        ->assertOk()
        ->assertDownload('invoice.pdf');

    $this->get(route('documents.preview', $document))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('guests cannot download or preview private documents', function () {
    $document = documentWithFile();

    auth()->logout();

    $this->get(route('documents.download', $document))->assertRedirect(route('login'));
    $this->get(route('documents.preview', $document))->assertRedirect(route('login'));
});

test('a document path outside the private disk is never served', function () {
    $document = Document::factory()->create([
        'path' => '../../.env',
        'stored_filename' => 'escape.pdf',
    ]);

    $this->get(route('documents.download', $document))->assertNotFound();
    $this->get(route('documents.preview', $document))->assertNotFound();
});

test('deleting a document removes the record, the file and records an audit entry', function () {
    $document = documentWithFile();
    $path = $document->path;

    Livewire::test(Index::class)
        ->call('delete', $document->id);

    expect(Document::query()->find($document->id))->toBeNull();
    Storage::disk('local')->assertMissing($path);

    expect(AuditLog::query()->where('action', 'document.deleted')->exists())->toBeTrue();
});

test('deleting one document does not remove another document file', function () {
    $first = documentWithFile('first.pdf');
    $second = documentWithFile('second.pdf');

    Livewire::test(Index::class)
        ->call('delete', $first->id);

    Storage::disk('local')->assertMissing($first->path);
    Storage::disk('local')->assertExists($second->path);
});

test('replacing a file removes the previous file', function () {
    $document = documentWithFile('old.pdf');
    $oldPath = $document->path;

    Livewire::test(Form::class, ['document' => $document])
        ->set('file', UploadedFile::fake()->create('new.pdf', 40, 'application/pdf'))
        ->call('save')
        ->assertHasNoErrors();

    $document->refresh();

    expect($document->original_filename)->toBe('new.pdf')
        ->and($document->path)->not->toBe($oldPath);

    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($document->path);
});

test('the document list can be searched and filtered by category', function () {
    documentWithFile('invoice.pdf');
    documentWithFile('photo.jpg', 'image/jpeg', '%JPEG fake content', DocumentCategory::PropertyPhoto);

    Livewire::test(Index::class)
        ->set('search', 'invoice')
        ->assertSee('invoice.pdf')
        ->assertDontSee('photo.jpg');

    Livewire::test(Index::class)
        ->set('category', DocumentCategory::PropertyPhoto->value)
        ->assertSee('photo.jpg')
        ->assertDontSee('invoice.pdf');
});

test('an invalid linked record is rejected', function () {
    Livewire::test(Form::class)
        ->set('file', UploadedFile::fake()->create('file.pdf', 10, 'application/pdf'))
        ->set('category', DocumentCategory::Other->value)
        ->set('linkType', 'contract')
        ->set('linkId', '999999')
        ->call('save')
        ->assertHasErrors(['linkId']);

    expect(Document::count())->toBe(0);
});

test('attached documents appear on the contract page', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();
    $tenant = Tenant::factory()->create();
    $contract = RentalContract::factory()->for($unit)->for($tenant)->create();

    documentWithFile('signed-lease.pdf');

    Document::query()->firstOrFail()->update(['rental_contract_id' => $contract->id]);

    $this->get(route('contracts.show', $contract))
        ->assertOk()
        ->assertSee('signed-lease.pdf');
});
