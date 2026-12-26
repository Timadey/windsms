<?php

// Admins can override all of this in Admin Settings: see App\Services\Ai\AiSettings.
return [
    'default' => env('AI_PROVIDER', 'cohere'),

    'providers' => [
        'cohere' => [
            'api_key' => env('COHERE_API_KEY'),
            'model' => env('COHERE_MODEL') ?: 'command-a-03-2025',
            'base_url' => env('COHERE_BASE_URL', 'https://api.cohere.com/v2'),
        ],
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL') ?: 'gpt-6-luna',
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite',
        ],
    ],
];
