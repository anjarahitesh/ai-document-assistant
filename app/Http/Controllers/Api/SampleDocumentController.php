<?php

namespace App\Http\Controllers\Api;

use App\Actions\AddDocument;
use App\Enums\DocumentStatus;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use Illuminate\Http\Request;

class SampleDocumentController
{
    /** Adds the sample handbook, or answers with the one the visitor already has. */
    public function store(Request $request, AddDocument $addDocument): DocumentResource
    {
        $workspaceId = $request->session()->get('workspace_id');
        $existingDocument = Document::where('workspace_id', $workspaceId)
            ->where('is_sample', true)
            ->whereNot('status', DocumentStatus::Failed)
            ->first();

        return new DocumentResource($existingDocument ?? $addDocument->handle(
            $workspaceId,
            'Employee handbook (sample).pdf',
            resource_path('samples/employee-handbook.pdf'),
            isSample: true,
        ));
    }
}
