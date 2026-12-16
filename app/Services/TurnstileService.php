<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    public function verify(string $token, ?string $ip = null): bool
    {
        $secret = config('services.turnstile.secret');

        if (!$secret || !$token) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post(
                    'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                    array_filter([
                        'secret' => $secret,
                        'response' => $token,
                        'remoteip' => $ip,
                    ])
                );

            if (!$response->successful()) {
                return false;
            }

            $result = $response->json();

            return ($result['success'] ?? false) === true;
        } catch (\Throwable $e) {
            Log::warning('Turnstile verification failed', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
