<?php

namespace App\Http\Services;

use App\Models\Document;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ZipService
{
    /**
     * Packs the documents into a zip in the temporary folder and downloads it.
     * The zip is deleted once sent.
     *
     * Each file keeps its original name; repeated names get a counter
     * ("informe (2).pdf") so no document overwrites another. Documents whose
     * file is missing from the disk are skipped.
     *
     * @param  array<int, Document>  $documents
     *
     * @throws InvalidArgumentException when there are no documents, or none of them has its file.
     */
    public static function download(array $documents, string $filename = 'documentos.zip'): BinaryFileResponse
    {
        if ($documents === []) {
            throw new InvalidArgumentException('There are no documents to compress.');
        }

        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("The zip file [{$path}] could not be created.");
        }

        $names = [];

        foreach ($documents as $document) {
            if (! storage()->exists($document->filepath)) {
                continue;
            }

            ['filename' => $name, 'content' => $content] = read_document($document);
            $zip->addFromString(self::uniqueName($name, $names), $content);
        }

        if ($zip->numFiles === 0) {
            $zip->close();
            @unlink($path);

            throw new InvalidArgumentException('None of the documents has its file on the disk.');
        }

        $zip->close();

        return response()->download($path, $filename, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /**
     * Returns the name, or the name with a counter if it is already taken,
     * and records it as taken.
     *
     * @param  array<string, true>  $names
     */
    private static function uniqueName(string $name, array &$names): string
    {
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $basename = $extension === '' ? $name : Str::beforeLast($name, ".{$extension}");
        $candidate = $name;

        for ($counter = 2; isset($names[$candidate]); $counter++) {
            $candidate = $extension === ''
                ? "{$basename} ({$counter})"
                : "{$basename} ({$counter}).{$extension}";
        }

        $names[$candidate] = true;

        return $candidate;
    }
}
