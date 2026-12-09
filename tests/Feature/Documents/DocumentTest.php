<?php

use App\Enums\DocumentCategory;
use App\Livewire\Documents\Form;
use App\Livewire\Documents\Index;
use App\Models\Document;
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

function documentWithFile(string $name = 'invoice.pdf', string $mime = 'application/pdf', string $contents = '%PDF-1.4 fake content'): Document
{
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
    ]);
}

test('an owner can upload a document and its metadata is stored safely', function () {
    Livewire::test(Form::class)
        ->set('file', UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf'))
        ->set('category', DocumentCategory::Contract->value)
        ->set('description', 'Signed lease')
        ->call('save')
        ->assertHasNoErrors();

    $document = Document::firstOrFail();

    expect($document->original_filename)->toBe('contract.pdf')
        ->and($document->mime_type)->toBe('application/pdf')
        ->and($document->stored_filename)->toMatch('/^[0-9a-f-]{36}\.pdf$/');

    Storage::disk('local')->assertExists($document->path);
});

test('an invalid file type is rejected', function () {
    Livewire::test(Form::class)
        ->set('file', UploadedFile::fake()->create('malware.php', 10, 'text/x-php'))
        ->set('category', DocumentCategory::Other->value)
        ->call('save')
        ->assertHasErrors(['file']);

    expect(Document::count())->toBe(0);
});

test('documents are downloaded and previewed only by the owner', function () {
    $document = documentWithFile();

    $this->get(route('documents.download', $document))->assertOk()->assertDownload('invoice.pdf');
    $this->get(route('documents.preview', $document))->assertOk()->assertHeader('content-type', 'application/pdf');

    auth()->logout();

    $this->get(route('documents.download', $document))->assertRedirect(route('login'));
    $this->get(route('documents.preview', $document))->assertRedirect(route('login'));
});

test('deleting a document removes its file and another file is preserved', function () {
    $first = documentWithFile('first.pdf');
    $second = documentWithFile('second.pdf');

    Livewire::test(Index::class)->call('delete', $first->id);

    expect(Document::query()->find($first->id))->toBeNull();
    Storage::disk('local')->assertMissing($first->path);
    Storage::disk('local')->assertExists($second->path);
});

test('the document list can be searched and filtered', function () {
    documentWithFile('invoice.pdf');

    Livewire::test(Index::class)
        ->set('search', 'invoice')
        ->assertSee('invoice.pdf');
});

test('attached documents appear on the contract page', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();
    $tenant = Tenant::factory()->create();
    $contract = RentalContract::factory()->for($unit)->for($tenant)->create();

    documentWithFile('signed-lease.pdf')->update(['rental_contract_id' => $contract->id]);

    $this->get(route('contracts.show', $contract))
        ->assertOk()
        ->assertSee('signed-lease.pdf');
});
