<?php

namespace App\Actions;

use App\Enums\DocumentStatus;
use App\Jobs\PrepareDocument;
use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Stores a PDF and starts preparing it in the background. */
final class AddDocument
{
    public function handle(string $workspaceId, string $name, string $sourcePath, bool $isSample = false): Document
    {
        return DB::transaction(function () use ($workspaceId, $name, $sourcePath, $isSample): Document {
            $document = Document::create([
                'workspace_id' => $workspaceId,
                'name' => mb_substr($name, 0, 255),
                'is_sample' => $isSample,
                'status' => DocumentStatus::Preparing,
            ]);

            Storage::put($document->filePath(), (string) file_get_contents($sourcePath));
            PrepareDocument::dispatch($document)->afterCommit();

            return $document;
        });
    }
}
