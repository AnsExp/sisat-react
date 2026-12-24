<?php

use App\Models\Company;
use App\Models\Document;
use App\Support\DocumentCipher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

function storedDocument(string $content = '%PDF contenido médico'): Document
{
    return store_document(UploadedFile::fake()->createWithContent('certificado.pdf', $content), Company::first() ?? createRoleCompany('Acme'), 'certificate');
}

test('the file is saved encrypted and read back as the original', function () {
    $document = storedDocument();
    $file = Storage::disk('local')->get($document->filepath);

    expect($file)->not->toContain('contenido médico')->not->toContain('%PDF')
        ->and($document->exists)->toBeTrue()
        ->and($document->key)->toBe('certificate')
        ->and(read_document($document))->toBe(['filename' => 'certificado.pdf', 'content' => '%PDF contenido médico']);
});

test('the same content never gives the same file', function () {
    expect(DocumentCipher::encrypt('igual', '1/a'))->not->toBe(DocumentCipher::encrypt('igual', '1/a'));
});

test('the file of another document is refused in its place', function () {
    [$document, $other] = [storedDocument('uno'), storedDocument('dos')];
    $disk = Storage::disk('local');
    $disk->put($document->filepath, $disk->get($other->filepath));

    read_document($document);
})->throws(RuntimeException::class);

test('a changed file is refused', function (string $change) {
    $document = storedDocument();
    $disk = Storage::disk('local');
    $file = $disk->get($document->filepath);

    $disk->put($document->filepath, match ($change) {
        'one byte' => substr($file, 0, -1).chr(ord(substr($file, -1)) ^ 1),
        'cut' => substr($file, 0, 20),
        'replaced by a plain one' => 'otro contenido',
    });

    expect(fn () => read_document($document))->toThrow(RuntimeException::class);
})->with(['one byte', 'cut', 'replaced by a plain one']);

test('another key can not read it', function () {
    $document = storedDocument();
    config(['app.document_key' => 'base64:'.base64_encode(random_bytes(32))]);

    read_document($document);
})->throws(RuntimeException::class);

test('nothing is saved without a valid key', function (?string $key) {
    config(['app.document_key' => $key]);

    expect(fn () => storedDocument())->toThrow(RuntimeException::class)
        ->and(Storage::disk('local')->allFiles())->toBeEmpty()
        ->and(Document::count())->toBe(0);
})->with([null, '', 'base64:Y29ydGE=']);

test('it fails when the disk does not save the file', function () {
    Storage::shouldReceive('disk->put')->andReturn(false);

    storedDocument();
})->throws(RuntimeException::class);
