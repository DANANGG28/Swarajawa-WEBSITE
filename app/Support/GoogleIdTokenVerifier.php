<?php

namespace App\Support;

use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Throwable;

/**
 * Verifikasi Google ID token dari aplikasi mobile.
 *
 * Google Sign-In native memakai `serverClientId`, sehingga klaim `aud` pada ID
 * token berisi client ID aplikasi (Android/iOS) — bukan client ID web yang
 * dipakai driver Socialite default. Token dicoba pada driver `google` lebih
 * dulu, lalu pada setiap client ID mobile terdaftar.
 */
class GoogleIdTokenVerifier
{
    /**
     * @throws Throwable bila token tidak valid untuk semua audience terdaftar.
     */
    public function userFromIdToken(string $idToken): SocialiteUser
    {
        try {
            return Socialite::driver('google')
                ->stateless()
                ->userFromToken($idToken);
        } catch (Throwable $e) {
            $error = $e;
        }

        foreach ($this->mobileClientIds() as $clientId) {
            try {
                return Socialite::buildProvider(GoogleProvider::class, [
                    'client_id' => $clientId,
                    'client_secret' => config('services.google.client_secret'),
                    'redirect' => config('services.google.redirect'),
                ])->stateless()->userFromToken($idToken);
            } catch (Throwable $e) {
                // Audience mismatch bukan kegagalan akhir: coba client ID berikutnya.
                $error = $e;
            }
        }

        throw $error;
    }

    /**
     * Client ID aplikasi mobile yang boleh muncul pada klaim `aud`.
     *
     * @return list<string>
     */
    public function mobileClientIds(): array
    {
        $ids = [];

        foreach ((array) config('services.google.mobile_client_ids', []) as $candidate) {
            $id = trim((string) $candidate);

            if ($id !== '' && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
