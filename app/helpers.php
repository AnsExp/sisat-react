<?php

use App\Models\Company;
use App\Models\Document;
use App\Support\DocumentCipher;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Helpers generales
|--------------------------------------------------------------------------
|
| Funciones globales de uso general que no pertenecen a ningún módulo
| específico. Se cargan automáticamente vía la sección "autoload.files"
| de composer.json.
|
| Cada función va protegida con function_exists() para no colisionar con
| helpers de Laravel o de paquetes de terceros.
|
*/

if (! function_exists('storage')) {
    function storage()
    {
        return Storage::disk('local');
    }
}

if (! function_exists('slugify')) {
    /**
     * Genera un slug URL-friendly a partir de una cadena de texto.
     *
     * Translitera acentos y caracteres especiales a ASCII
     * ("Investigación Epidemiológica" → "investigacion-epidemiologica").
     */
    function slugify(string $text, string $separator = '-'): string
    {
        return Str::slug($text, $separator);
    }
}

if (! function_exists('sha256')) {
    /**
     * Devuelve el hash SHA-256 (hexadecimal, 64 caracteres) de una cadena.
     */
    function sha256(string $text): string
    {
        return hash('sha256', $text);
    }
}

if (! function_exists('download_pdf')) {
    function download_pdf(string $view, array $data = [], ?string $filename = null)
    {
        $paper = $data['paper'] ?? 'a4';
        $orientation = $data['orientation'] ?? 'portrait';

        return response()->streamDownload(
            fn () => print (Pdf::loadView($view, $data)
                ->setPaper($paper, $orientation)
                ->output()),
            $filename ?? 'document.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}

if (! function_exists('put_document')) {
    /**
     * Encrypts the content, saves it with a random name and creates its
     * Document. It fails if the file was not saved, so no record is left
     * without its file. The document still has to be attached to its owners.
     *
     * @param  array<string, mixed>|null  $snapshot
     */
    function put_document(string $content, string $filename, Company $company, ?string $key = null, ?array $snapshot = null): Document
    {
        $filepath = (string) Str::uuid();

        if (! storage()->put($filepath, DocumentCipher::encrypt($content, $filepath))) {
            throw new RuntimeException("The document [{$filepath}] could not be saved.");
        }

        return Document::create([
            'company_id' => $company->id,
            'key' => $key,
            'snapshot' => $snapshot,
            'filename' => $filename,
            'filepath' => $filepath,
        ]);
    }
}

if (! function_exists('store_document')) {
    /**
     * Saves an uploaded file, encrypted, and returns its Document.
     */
    function store_document(UploadedFile $file, Company $company, ?string $key = null): Document
    {
        return put_document($file->getContent(), $file->getClientOriginalName(), $company, $key);
    }
}

if (! function_exists('read_document')) {
    /**
     * The name and the original content of a document.
     *
     * @return array{filename: string, content: string}
     *
     * @throws RuntimeException when the file is missing, was changed or is the one of another document.
     */
    function read_document(Document $document): array
    {
        $file = storage()->get($document->filepath);

        if ($file === null) {
            throw new RuntimeException("The file of the document [{$document->id}] is missing.");
        }

        return [
            'filename' => $document->filename,
            'content' => DocumentCipher::decrypt($file, $document->filepath),
        ];
    }
}
