<?php

return [
    /*
    |--------------------------------------------------------------------------
    | RAG Chatbot & Voice Tutor LLM (gateway OpenAI-compatible)
    |--------------------------------------------------------------------------
    |
    | Base URL dipatok ke gateway. Sebelumnya nilai default mengikuti
    | AI_PROVIDER_BASE_URL yang bisa menunjuk proxy lokal (localhost:20128),
    | sehingga chatbot dan latihan suara mati di environment tanpa proxy itu.
    |
    */

    'base_url' => env('AI_PROVIDER_BASE_URL', 'https://ai.sinau-app.my.id/v1'),

    'api_key' => env('AI_PROVIDER_API_KEY'),

    'model' => env('AI_PROVIDER_MODEL', 'ag/gemini-3-flash'),

    /*
    |--------------------------------------------------------------------------
    | Model cadangan
    |--------------------------------------------------------------------------
    |
    | Gateway membalas 404 "Requested entity was not found" untuk id model yang
    | sudah tidak dilayani provider (mis. `ag/gemini-3.8-flash`) dan 429 saat
    | kuota habis. Tanpa cadangan, ChatClient mengembalikan null dan chatbot
    | diam-diam jatuh ke jawaban mentah korpus. `ChatClient` mencoba daftar ini
    | berurutan setelah model utama gagal.
    |
    */
    'fallback_models' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('AI_PROVIDER_FALLBACK_MODELS', 'gemini/gemini-3.5-flash-lite')),
    ))),

    'timeout' => (int) env('AI_PROVIDER_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Model khusus feedback latihan ngomong
    |--------------------------------------------------------------------------
    |
    | Varian `-lite` memangkas reasoning token (~2.8 detik) pada uji koreksi
    | teks Jawa. Varian `ag/*-low` sudah tidak dilayani gateway (404), jadi
    | default diarahkan ke id `gemini/` yang masih hidup.
    |
    */
    'feedback_model' => env('AI_FEEDBACK_MODEL', 'gemini/gemini-3.5-flash-lite'),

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
