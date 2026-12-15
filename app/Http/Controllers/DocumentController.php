<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    /**
     * Downloads a document of the current company. The file is looked up by
     * its sha256 among the documents the user can open: several owners can
     * share the same file, and any of them gives the same content.
     */
    public function __invoke(Request $request, string $sha256)
    {
        $company = CurrentCompany::get($request);
        abort_if($company === null, 404);

        $document = Document::query()
            ->where('sha256', $sha256)
            ->visibleIn($company, $request->user())
            ->first();

        abort_if($document === null, 404);

        return download($document->filepath, $document->filename);
    }
}
