<?php

namespace App\Http\Controllers\Api;

use App\Actions\AddDocument;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $documents = Document::where('workspace_id', $request->session()->get('workspace_id'))->latest()->get();

        return DocumentResource::collection($documents);
    }

    public function store(StoreDocumentRequest $request, AddDocument $addDocument): DocumentResource
    {
        /** @var UploadedFile $file */
        $file = $request->file('file');

        return new DocumentResource($addDocument->handle(
            $request->session()->get('workspace_id'),
            $file->getClientOriginalName(),
            (string) $file->getRealPath(),
        ));
    }

    public function show(Document $document): DocumentResource
    {
        return new DocumentResource($document);
    }

    /** Removes the document with its passages, questions and file. */
    public function destroy(Document $document): Response
    {
        $document->delete();
        Storage::delete($document->filePath());

        return response()->noContent();
    }
}
