<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Document $document)
    {
        return download($document->filepath, $document->filename);
    }
}
