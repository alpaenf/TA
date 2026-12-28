<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ocr' => [
        'primary_provider' => env('OCR_PRIMARY_PROVIDER', 'groq'),
        'gemini_api_key' => env('GOOGLE_VISION_API_KEY', env('OPENAI_API_KEY')),
        'gemini_models' => [
            env('GEMINI_OCR_MODEL', 'gemini-3.5-flash-lite'),
            env('GEMINI_OCR_FALLBACK_MODEL', 'gemini-3.8-flash'),
        ],
        'groq_api_key' => env('GROQ_API_KEY'),
        'groq_models' => [
            env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b'),
        ],
        'ai_engine_url' => env('AI_ENGINE_URL'),
        'cache_ttl_seconds' => (int) env('OCR_CACHE_TTL', 3600),
        'include_red_digits' => filter_var(env('OCR_INCLUDE_RED_DIGITS', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'anomaly' => [
        'ai_engine_url' => env('AI_ENGINE_URL'),
        'use_llm_explanation' => filter_var(env('ANOMALY_USE_LLM', false), FILTER_VALIDATE_BOOLEAN),
        'groq_api_key' => env('GROQ_API_KEY'),
        'groq_text_model' => env('GROQ_TEXT_MODEL', 'qwen/qwen3.8-27b'),
        'gemini_api_key' => env('GOOGLE_VISION_API_KEY', env('OPENAI_API_KEY')),
        'openai_base_url' => env('OPENAI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/openai/'),
        'gemini_model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],

];
