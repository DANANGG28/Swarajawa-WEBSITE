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

    'model' => env('AI_PROVIDER_MODEL', 'ag/gemini-3.8-flash'),

    'timeout' => (int) env('AI_PROVIDER_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Model khusus feedback latihan ngomong
    |--------------------------------------------------------------------------
    |
    | `gemini-3.8-flash` mengaktifkan reasoning token yang menambah ~2.8 detik.
    | Varian `-low` mematikan itu: p50 3.0s vs 5.8s, akurasi setara pada uji
    | koreksi teks Jawa. Model chat utama tidak diubah.
    |
    */
    'feedback_model' => env('AI_FEEDBACK_MODEL', 'ag/gemini-3.8-flash-low'),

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
