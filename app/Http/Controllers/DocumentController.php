<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    /**
     * Downloads a document of the current company.
     */
    public function __invoke(Request $request, Document $document)
    {
        $company = CurrentCompany::get($request);
        abort_if($company === null, 404);

        abort_unless(Document::query()->visibleIn($company, $request->user())->whereKey($document)->exists(), 404);
        abort_unless(storage()->exists($document->filepath), 404);

        // Read before answering: a damaged file must be an error, not a broken download.
        ['filename' => $filename, 'content' => $content] = read_document($document);

        return response()->streamDownload(fn () => print ($content), $filename);
    }
}
