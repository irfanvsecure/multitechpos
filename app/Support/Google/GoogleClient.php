<?php

namespace App\Support\Google;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Minimal read-only Google API client for a service account (no Google SDK needed):
 * signs a JWT with the key file, swaps it for an access token and caches the token.
 */
class GoogleClient
{
    public const SCOPES = [
        'https://www.googleapis.com/auth/analytics.readonly',
        'https://www.googleapis.com/auth/webmasters.readonly',
    ];

    public function credentialsPath(): ?string
    {
        $p = config('services.google.credentials');

        return is_string($p) && $p !== '' ? $p : null;
    }

    /** @return array{client_email: string, private_key: string, project_id?: string} */
    public function credentials(): array
    {
        $path = $this->credentialsPath();
        if (! $path) {
            throw new GoogleException('GOOGLE_APPLICATION_CREDENTIALS is not set in the server .env.');
        }
        if (! is_file($path) || ! is_readable($path)) {
            throw new GoogleException("The Google key file was not found or is not readable at $path (check the path and chmod 600).");
        }
        $json = json_decode((string) file_get_contents($path), true);
        if (! is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            throw new GoogleException('The Google key file is not a valid service-account JSON key.');
        }

        return $json;
    }

    public function serviceAccountEmail(): string
    {
        return $this->credentials()['client_email'];
    }

    public function token(): string
    {
        $cred = $this->credentials();
        $key = 'google.token.'.md5($cred['client_email']);
        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $now = time();
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $b64(json_encode([
            'iss' => $cred['client_email'],
            'scope' => implode(' ', self::SCOPES),
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $pk = openssl_pkey_get_private($cred['private_key']);
        if (! $pk || ! openssl_sign("$head.$claims", $sig, $pk, OPENSSL_ALGO_SHA256)) {
            throw new GoogleException('The private key in the Google key file could not be used to sign.');
        }

        $res = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => "$head.$claims.".$b64($sig),
        ]);
        if (! $res->ok() || ! $res->json('access_token')) {
            throw new GoogleException('Google refused the service account: '.($res->json('error_description') ?: $res->json('error') ?: 'HTTP '.$res->status()));
        }
        Cache::put($key, $res->json('access_token'), max(60, (int) $res->json('expires_in', 3600) - 300));

        return $res->json('access_token');
    }

    public function http(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->timeout(30);
    }

    /** Turn a failed Google response into a readable exception. */
    public function check(Response $res, string $what): array
    {
        if ($res->successful()) {
            return $res->json() ?? [];
        }
        $msg = $res->json('error.message') ?: 'HTTP '.$res->status();
        $hint = match (true) {
            $res->status() === 403 && str_contains($msg, 'has not been used') => ' Enable the API in the Google Cloud project, wait a few minutes and retry.',
            $res->status() === 403 => ' Add the service account ('.$this->serviceAccountEmail().') as a user on the property.',
            default => '',
        };
        throw new GoogleException("$what failed: $msg.$hint");
    }
}
