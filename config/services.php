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

    'frontend' => [
        'url' => env('FRONTEND_URL', env('APP_URL')),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'apple' => [
        'client_id' => env('APPLE_CLIENT_ID'),
        'client_ids' => array_filter(array_map('trim', explode(',', (string) env('APPLE_CLIENT_IDS', env('APPLE_CLIENT_ID', ''))))),
        'redirect' => env('APPLE_REDIRECT_URI'),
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

    'htut_central_auth' => [
        'url' => env('HTUT_CENTRAL_AUTH_URL', 'http://localhost:8000'),
        'project_id' => env('HTUT_CENTRAL_AUTH_PROJECT_ID', 'htut_ai'),
        'project_secret' => env('HTUT_CENTRAL_AUTH_PROJECT_SECRET', 'sec_htut_ai_dev_secret_2026'),
        'api_key' => env('HTUT_CENTRAL_AUTH_API_KEY', 's2s_htut_ai_live_key_2026'),
        'redirect_uri' => env('HTUT_CENTRAL_AUTH_REDIRECT_URI', 'http://localhost:8001/v1/auth/htut/callback'),
    ],

    'ecosystem_s2s' => [
        'api_key' => env('HTUT_AI_S2S_KEY'),
        'secret' => env('HTUT_AI_S2S_SECRET'),
        'allowed_projects' => array_values(array_filter(array_map('trim', explode(',', (string) env('HTUT_AI_S2S_ALLOWED_PROJECTS', 'ballonestar,nayla,tatlan,starchannel'))))),
        'allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('HTUT_AI_S2S_ALLOWED_IPS', ''))))),
        'timestamp_tolerance_seconds' => (int) env('HTUT_AI_S2S_TIMESTAMP_TOLERANCE', 300),
    ],

    'walmae' => [
        'url' => env('WALMAE_URL', 'https://cp.walmae.net'),
        'token' => env('WALMAE_TOKEN', ''),
    ],

    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'credentials_json' => env('FIREBASE_CREDENTIALS_JSON'),
        'project_id' => env('FIREBASE_PROJECT_ID'),
    ],

    /*
    | Read-only RAG client for Open WebUI's pgvector knowledge base (used by Astrology chat).
    | The embedding model must match the model Open WebUI used to index the collection.
    */
    'rag' => [
        'collection' => env('RAG_COLLECTION'),
        'top_k' => (int) env('RAG_TOP_K', 10),
        'vector_length' => (int) env('RAG_VECTOR_LENGTH', 1536),
        'max_chunk_chars' => (int) env('RAG_MAX_CHUNK_CHARS', 1500),

        'embedding' => [
            'driver' => env('RAG_EMBEDDING_DRIVER', 'openai'),
            'url' => env('RAG_EMBEDDING_URL'),
            'key' => env('RAG_EMBEDDING_API_KEY'),
            'model' => env('RAG_EMBEDDING_MODEL'),
        ],

        'chat' => [
            'url' => env('RAG_CHAT_URL'),
            'key' => env('RAG_CHAT_API_KEY'),
            'model' => env('RAG_CHAT_MODEL', 'deepseek-v4.1-flash'),
            'session_header' => env('RAG_CHAT_SESSION_HEADER', 'x-opencode-session'),
        ],
    ],

];
