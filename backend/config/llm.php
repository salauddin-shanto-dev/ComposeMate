<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default LLM Provider
    |--------------------------------------------------------------------------
    |
    | This option controls the default LLM provider resolved by LLMManager.
    | Business logic depends only on LLMServiceInterface and never references
    | a specific vendor implementation directly.
    |
    */

    'default' => env('LLM_PROVIDER', 'gemini'),

    /*
    |--------------------------------------------------------------------------
    | Default Generation Options
    |--------------------------------------------------------------------------
    */

    'timeout' => (int) env('LLM_TIMEOUT', 30),

    'temperature' => (float) env('LLM_TEMPERATURE', 0.7),

    'max_tokens' => (int) env('LLM_MAX_TOKENS', 1500),

    /*
    |--------------------------------------------------------------------------
    | LLM Providers
    |--------------------------------------------------------------------------
    |
    | Configure each supported provider adapter here. Adding a new provider
    | requires adding its config block here, implementing LLMServiceInterface,
    | and registering it in LLMManager.
    |
    */

    'providers' => [

        'gemini' => [
            'api_key' => env('LLM_API_KEY', ''),
            'base_url' => rtrim((string) env('LLM_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'), '/'),
            'model' => env('LLM_MODEL', 'gemini-3.5-flash-lite'),
            'timeout' => (int) env('LLM_TIMEOUT', 30),
            'temperature' => (float) env('LLM_TEMPERATURE', 0.7),
            'max_tokens' => (int) env('LLM_MAX_TOKENS', 1500),
        ],

    ],

];
