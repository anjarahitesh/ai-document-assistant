<?php

namespace App\Http\Controllers\Api;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentFileController
{
    public function show(Document $document): StreamedResponse
    {
        return Storage::response($document->filePath(), 'document.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
