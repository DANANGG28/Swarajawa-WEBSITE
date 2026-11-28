<?php

namespace Tests\Feature;

use App\Services\Ai\RagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LatihanNgomongPerfTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Model default `gemini-3.8-flash` mengaktifkan reasoning token (~2.8 detik
     * tambahan). Jalur feedback latihan ngomong harus memakai model cepat.
     */
    public function test_feedback_uses_fast_model_and_token_cap(): void
    {
        config()->set('ai.base_url', 'https://ai.test/v1');
        config()->set('ai.api_key', 'test-key');
        config()->set('ai.feedback_model', 'ag/gemini-3.8-flash-low');

        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Perbaiki ejaan "ulo" jadi "kula".']]],
            ]),
        ]);

        app(RagService::class)->askDirect('referensi vs transkrip', 0.4, config('ai.feedback_model'), ['max_tokens' => 120]);

        Http::assertSent(function ($request): bool {
            return $request['model'] === 'ag/gemini-3.8-flash-low'
                && $request['max_tokens'] === 120
                && $request['stream'] === false;
        });
    }

    public function test_ask_direct_without_override_keeps_default_model(): void
    {
        config()->set('ai.base_url', 'https://ai.test/v1');
        config()->set('ai.api_key', 'test-key');
        config()->set('ai.model', 'ag/gemini-3.8-flash');

        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'ok']]],
            ]),
        ]);

        app(RagService::class)->askDirect('prompt biasa');

        Http::assertSent(fn ($request): bool => $request['model'] === 'ag/gemini-3.8-flash'
            && ! isset($request['max_tokens']));
    }
}
