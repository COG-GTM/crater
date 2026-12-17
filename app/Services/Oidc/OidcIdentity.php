<?php

namespace Crater\Services\Oidc;

use Crater\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OidcIdentity
{
    /**
     * Resolve the user for a request carrying an OIDC access token
     * (Authorization: Bearer <jwt>) from the configured provider.
     */
    public static function fromRequest(Request $request): ?User
    {
        $token = (string) $request->bearerToken();
        $issuer = config('oidc.issuer');

        if (empty($issuer) || empty(config('oidc.client_id')) || ! static::isIssuedByProvider($token, $issuer)) {
            return null;
        }

        $client = app(OidcClient::class, [
            'provider_url' => $issuer,
            'client_id' => config('oidc.client_id'),
            'client_secret' => config('oidc.client_secret'),
            'issuer' => $issuer,
        ]);

        $client->setTimeout((int) config('oidc.timeout', 5));

        try {
            $claims = $client->validateAccessToken($token);
        } catch (\Throwable $e) {
            Log::warning('OIDC: access token validation failed', ['error' => $e->getMessage()]);

            return null;
        }

        $email_claim = config('oidc.email_claim', 'email');
        $email = $claims->{$email_claim} ?? null;
        $email_verified = $claims->email_verified ?? ($email_claim !== 'email');

        if (! is_string($email) || $email === '' || $email_verified !== true) {
            return null;
        }

        return User::where('email', $email)->first();
    }

    /**
     * Whether the (not yet verified) token is a JWT that claims to come from the issuer.
     * Sanctum personal access tokens and other bearer tokens are left to their own guards.
     */
    protected static function isIssuedByProvider(string $token, string $issuer): bool
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return false;
        }

        $claims = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), false);

        return is_object($claims) && is_string($claims->iss ?? null) && rtrim($claims->iss, '/') === rtrim($issuer, '/');
    }
}
