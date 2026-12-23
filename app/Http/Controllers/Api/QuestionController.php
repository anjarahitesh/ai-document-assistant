<?php

namespace App\Http\Controllers\Api;

use App\Actions\AnswerQuestion;
use App\Enums\DocumentStatus;
use App\Enums\QuestionStatus;
use App\Http\Requests\StoreQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Document;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionController
{
    private const int MAX_SECONDS = 180;

    /** The conversation so far. Questions that failed or were left halfway are not a part of it. */
    public function index(Document $document): AnonymousResourceCollection
    {
        $questions = $document->questions()->where('status', QuestionStatus::Answered)->oldest('id')->get();

        return QuestionResource::collection($questions);
    }

    /** Saves the question and streams the answer as server-sent events. */
    public function store(StoreQuestionRequest $request, Document $document, AnswerQuestion $answerQuestion): StreamedResponse
    {
        abort_unless($document->status === DocumentStatus::Ready, 409, 'This document is not ready for questions yet.');

        $question = $document->questions()->create([
            'question' => $request->string('question')->trim()->value(),
            'status' => QuestionStatus::Answering,
        ]);

        // When the visitor leaves, PHP would stop at once and the question would stay unfinished forever.
        ignore_user_abort(true);
        set_time_limit(self::MAX_SECONDS);

        return response()->eventStream(fn () => $answerQuestion->handle($document, $question), endStreamWith: null);
    }
}
