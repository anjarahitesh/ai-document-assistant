<?php

namespace App\Jobs;

use App\Documents\PassageDraft;
use App\Documents\PassageSplitter;
use App\Documents\PdfReader;
use App\Documents\UnreadablePdf;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\Passage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Throwable;

/** Reads the PDF, cuts it into passages and stores the meaning of each, so it can be searched. */
class PrepareDocument implements ShouldQueue
{
    use Queueable;

    private const int PASSAGES_PER_REQUEST = 100;

    public int $tries = 3;

    /** @var list<int> Seconds to wait when the AI provider is busy. */
    public array $backoff = [5, 20];

    /** Shorter than the queue's retry_after (90 seconds), so one document is never prepared twice at once. */
    public int $timeout = 80;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly Document $document) {}

    public function handle(PdfReader $pdfReader, PassageSplitter $passageSplitter): void
    {
        try {
            $pages = $pdfReader->read(Storage::path($this->document->filePath()));
            $drafts = $passageSplitter->split($pages);

            if ($drafts === []) {
                throw new UnreadablePdf('The PDF contains no text. A scan has to be made searchable first.');
            }
        } catch (UnreadablePdf $exception) {
            // Trying again cannot help: the file itself is the problem.
            $this->document->update(['status' => DocumentStatus::Failed, 'failure_reason' => $exception->getMessage()]);

            return;
        }

        $rows = [];

        foreach (array_chunk($drafts, self::PASSAGES_PER_REQUEST) as $chunk) {
            $embeddings = Embeddings::for(array_map(fn (PassageDraft $draft): string => $draft->textForEmbedding(), $chunk))
                ->dimensions(config()->integer('assistant.embedding_dimensions'))
                ->cache()
                ->generate()
                ->embeddings;

            foreach ($chunk as $index => $draft) {
                $rows[] = [
                    'document_id' => $this->document->id,
                    'position' => count($rows),
                    'page_number' => $draft->pageNumber,
                    'heading' => $draft->heading,
                    'text' => $draft->text,
                    'boxes' => json_encode($draft->boxes, JSON_THROW_ON_ERROR),
                    'embedding' => json_encode($embeddings[$index], JSON_THROW_ON_ERROR),
                ];
            }
        }

        DB::transaction(function () use ($rows, $pages): void {
            // A second attempt starts clean.
            $this->document->passages()->delete();

            foreach (array_chunk($rows, self::PASSAGES_PER_REQUEST) as $chunk) {
                Passage::insert($chunk);
            }

            $this->document->update(['status' => DocumentStatus::Ready, 'page_count' => count($pages)]);
        });
    }

    public function failed(?Throwable $exception): void
    {
        $this->document->update([
            'status' => DocumentStatus::Failed,
            'failure_reason' => 'The document could not be prepared. Delete it and upload it again in a few minutes.',
        ]);
    }
}
