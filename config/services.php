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

    /*
    |--------------------------------------------------------------------------
    | Google OAuth (Laravel Socialite)
    |--------------------------------------------------------------------------
    | Kredensial diisi pada .env (GOOGLE_*). Bila kosong, tombol "Masuk dengan
    | Google" akan menampilkan pesan bahwa login Google belum dikonfigurasi.
    */

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),

        // Client ID aplikasi mobile. ID token dari Google Sign-In native
        // ber-`aud` client ID aplikasi (dipakai sebagai `serverClientId`),
        // bukan client ID web di atas. Pisahkan beberapa nilai dengan koma.
        'mobile_client_ids' => array_values(array_filter(array_map('trim', explode(
            ',',
            (string) (env('GOOGLE_MOBILE_CLIENT_IDS')
                ?: '915311225235-kekuops6gtuuu206nq145kfdv0p8e0a3.apps.googleusercontent.com')
        )))),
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

    /*
    |--------------------------------------------------------------------------
    | SINAU APP — AI Speech vendors (setup-tts-stt-live.md)
    |--------------------------------------------------------------------------
    | TTS memakai edge-tts (tanpa API key) & STT memakai ElevenLabs Scribe.
    | Bila kredensial STT kosong / edge-tts gagal, service otomatis memakai
    | mode mock deterministik agar demo tetap berjalan (PRD §9 mitigasi).
    */

    'elevenlabs' => [
        'api_key' => env('ELEVENLABS_API_KEY'),
        'stt_model' => env('ELEVENLABS_STT_MODEL', 'scribe_v2'),
        'language' => env('ELEVENLABS_STT_LANGUAGE', 'jav'),
    ],

    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
        'whisper_model' => env('GROQ_WHISPER_MODEL', 'whisper-large-v3'),
        // Glosarium kosakata Jawa untuk mem-bias Whisper. Kosong = tidak dikirim.
        'prompt' => env('GROQ_WHISPER_PROMPT', ''),
        // Gateway ai.sinau-app.my.id belum punya kredensial STT
        // ("No credentials for provider: groq"), jadi default tetap Groq langsung.
        'transcription_url' => env('STT_TRANSCRIPTION_URL', 'https://api.groq.com/openai/v1/audio/transcriptions'),
        // Cadangan LLM ketika gateway AI tidak bisa dijangkau (DNS/refused/timeout).
        'chat_url' => env('GROQ_CHAT_URL', 'https://api.groq.com/openai/v1/chat/completions'),
        'chat_model' => env('GROQ_CHAT_MODEL', 'qwen/qwen3.8-27b'),
    ],

    'stt' => [
        // Scribe akurat untuk `jav`; Whisper Groq cepat tapi salah kosakata Jawa
        // ("nyuwun" → "nyewon"). Groq hanya cadangan.
        'driver' => env('STT_DRIVER', 'elevenlabs'),
    ],

    'edge_tts' => [
        'binary' => env('EDGE_TTS_BINARY', 'edge-tts'),
        'voice_default' => env('EDGE_TTS_VOICE', 'jv-ID-DimasNeural'),
        'voice_dimas' => env('EDGE_TTS_VOICE_DIMAS', 'jv-ID-DimasNeural'),
        'voice_siti' => env('EDGE_TTS_VOICE_SITI', 'jv-ID-SitiNeural'),
        'voice_feedback' => env('EDGE_TTS_VOICE_FEEDBACK', 'id-ID-ArdiNeural'),
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'live_translate_model' => env('GEMINI_LIVE_MODEL', 'gemini-3.5-live-translate-preview'),
    ],

];
