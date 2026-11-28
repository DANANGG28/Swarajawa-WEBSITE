<?php

return [
    /*
    |--------------------------------------------------------------------------
    | RAG Chatbot AI Provider (OpenAI-compatible custom provider/proxy)
    |--------------------------------------------------------------------------
    |
    | Semua nilai diambil dari .env agar tidak ada API key yang ter-hardcode
    | maupun ter-commit ke repositori. Base URL default sengaja dibiarkan
    | null supaya tidak mengunci ke localhost — gampang diganti per
    | environment (mis. hostname container saat deploy).
    |
    */

    'base_url' => env('AI_PROVIDER_BASE_URL'),

    'api_key' => env('AI_PROVIDER_API_KEY'),

    'model' => env('AI_PROVIDER_MODEL', 'gemini-3.8-flash'),

    'timeout' => (int) env('AI_PROVIDER_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Vector Embedding (gateway OpenAI-compatible, POST /v1/embeddings)
    |--------------------------------------------------------------------------
    |
    | Base URL sengaja dipatok ke gateway, bukan mewarisi AI_PROVIDER_BASE_URL,
    | karena AI_PROVIDER_BASE_URL bisa menunjuk proxy lokal (localhost:20128)
    | yang tidak menyediakan endpoint embeddings di setiap environment.
    | AI_EMBEDDING_* hanya perlu diisi bila memang ingin memakai endpoint lain.
    |
    */
    'embedding_model' => env('AI_EMBEDDING_MODEL', 'gemini/gemini-embedding-2'),

    'embedding_dimension' => (int) env('AI_EMBEDDING_DIMENSION', 768),

    'embedding_api_key' => env('AI_EMBEDDING_API_KEY', env('AI_PROVIDER_API_KEY')),

    'embedding_base_url' => env('AI_EMBEDDING_BASE_URL', 'https://ai.sinau-app.my.id/v1'),

    'embedding_retries' => (int) env('AI_EMBEDDING_RETRIES', 5),

    'embedding_retry_backoff' => (int) env('AI_EMBEDDING_RETRY_BACKOFF', 10),

    'embedding_pause_ms' => (int) env('AI_EMBEDDING_PAUSE_MS', 2000),
];
