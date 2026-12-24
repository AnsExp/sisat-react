<?php

use App\Http\Services\ZipService;
use App\Models\Document;
use App\Support\DocumentCipher;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Stores the content on the local disk and returns an unsaved document that
 * points to it: the service only reads the file name and path.
 */
function zipDocument(string $filename, ?string $content = null): Document
{
    $filepath = hash('sha256', $filename.$content).'.pdf';

    if ($content !== null) {
        Storage::disk('local')->put($filepath, DocumentCipher::encrypt($content, $filepath));
    }

    return new Document(['filename' => $filename, 'filepath' => $filepath]);
}

/**
 * Contents of the downloaded zip, by name. Deletes the temporary zip.
 *
 * @return array<string, string>
 */
function zipContents(BinaryFileResponse $response): array
{
    $path = $response->getFile()->getPathname();
    $zip = new ZipArchive;
    $zip->open($path);

    $contents = [];
    for ($index = 0; $index < $zip->numFiles; $index++) {
        $contents[$zip->getNameIndex($index)] = $zip->getFromIndex($index);
    }

    $zip->close();
    unlink($path);

    return $contents;
}

test('downloads a zip with every document under its original name', function () {
    Storage::fake('local');

    $response = ZipService::download([
        zipDocument('informe.pdf', 'contenido del informe'),
        zipDocument('certificado.pdf', 'contenido del certificado'),
    ], 'expediente.zip');

    expect($response->headers->get('Content-Disposition'))->toContain('expediente.zip')
        ->and(zipContents($response))->toBe([
            'informe.pdf' => 'contenido del informe',
            'certificado.pdf' => 'contenido del certificado',
        ]);
});

test('numbers repeated file names instead of overwriting them', function () {
    Storage::fake('local');

    $response = ZipService::download([
        zipDocument('informe.pdf', 'primero'),
        zipDocument('informe.pdf', 'segundo'),
        zipDocument('informe.pdf', 'tercero'),
    ]);

    expect(zipContents($response))->toBe([
        'informe.pdf' => 'primero',
        'informe (2).pdf' => 'segundo',
        'informe (3).pdf' => 'tercero',
    ]);
});

test('skips documents whose file is missing from the disk', function () {
    Storage::fake('local');

    $response = ZipService::download([
        zipDocument('informe.pdf', 'contenido'),
        zipDocument('perdido.pdf'),
    ]);

    expect(zipContents($response))->toBe(['informe.pdf' => 'contenido']);
});

test('rejects an empty list of documents', function () {
    ZipService::download([]);
})->throws(InvalidArgumentException::class);

test('rejects documents when none of them has its file', function () {
    Storage::fake('local');

    ZipService::download([zipDocument('perdido.pdf')]);
})->throws(InvalidArgumentException::class);
