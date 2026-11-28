<?php

namespace App\Support;

/**
 * Aturan URL gateway AI (OpenAI-compatible).
 *
 * Gateway selalu dipanggil dengan suffix `/v1`, jadi nilai env boleh berupa
 * host saja (`https://ai.sinau-app.my.id`) atau sudah lengkap.
 */
class AiGateway
{
    public const DEFAULT_BASE_URL = 'https://ai.sinau-app.my.id/v1';

    public static function normalizeBaseUrl(?string $url): string
    {
        $url = rtrim(trim((string) $url), '/');

        if ($url === '') {
            return '';
        }

        return str_ends_with($url, '/v1') ? $url : $url.'/v1';
    }

    public static function chatUrl(?string $url): string
    {
        $base = self::normalizeBaseUrl($url);

        return $base === '' ? '' : $base.'/chat/completions';
    }

    public static function embeddingsUrl(?string $url): string
    {
        $base = self::normalizeBaseUrl($url);

        return $base === '' ? '' : $base.'/embeddings';
    }
}
