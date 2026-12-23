<?php

namespace App\Models;

use App\Enums\QuestionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $document_id
 * @property string $question
 * @property string $answer With markers such as [1] that refer to a citation, or [none] at the start.
 * @property list<array{number: int, pageNumber: int, text: string, boxes: list<array{float, float, float, float}>}> $citations
 * @property QuestionStatus $status
 * @property ?int $input_tokens
 * @property ?int $output_tokens
 */
class Question extends Model
{
    protected $guarded = [];

    protected $attributes = ['answer' => '', 'citations' => '[]'];

    protected function casts(): array
    {
        return ['citations' => 'array', 'status' => QuestionStatus::class];
    }

    /** @return BelongsTo<Document, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
