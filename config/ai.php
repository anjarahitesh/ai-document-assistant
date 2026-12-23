<?php

return [
    'default' => 'openai',
    'default_for_embeddings' => 'openai',

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
            'individually' => true,
        ],
    ],

    'providers' => [
        'openai' => [
            'driver' => 'openai',
            'key' => env('OPENAI_API_KEY'),
            'url' => env('OPENAI_URL', 'https://api.openai.com/v1'),
            // Conversations are kept in our own database, not at OpenAI.
            'store' => false,
            'models' => [
                'text' => ['default' => env('OPENAI_MODEL', 'gpt-6-luna')],
                'embeddings' => ['default' => 'text-embedding-3-small'],
            ],
        ],
    ],
];
