<?php

return [
    'max_file_kilobytes' => 10 * 1024,
    'max_pages' => 150,

    /** Must match the size of the embedding column. */
    'embedding_dimensions' => 1536,

    /** Passages the assistant receives per search. */
    'passages_per_search' => 6,

    /** Earlier questions the assistant remembers, for "and for part-time staff?". */
    'remembered_questions' => 4,

    /** The reader of PDF files runs in Node. */
    'node_binary' => env('NODE_BINARY', 'node'),

    /** Written by `php artisan assistant:evaluate`, shown on the Quality page. */
    'quality_report' => env('ASSISTANT_QUALITY_REPORT', 'resources/evaluation/results.json'),

    /** Every question and upload costs money at the AI provider. */
    'limits' => [
        'uploads_per_hour' => (int) env('ASSISTANT_UPLOADS_PER_HOUR', 10),
        'questions_per_minute' => (int) env('ASSISTANT_QUESTIONS_PER_MINUTE', 8),
        'questions_per_day' => (int) env('ASSISTANT_QUESTIONS_PER_DAY', 60),
        'questions_per_day_for_everyone' => (int) env('ASSISTANT_QUESTIONS_PER_DAY_FOR_EVERYONE', 500),
    ],
];
