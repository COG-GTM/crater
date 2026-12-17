<?php

namespace Crater\Services\Oidc;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Jumbojett\OpenIDConnectClient;
use Jumbojett\OpenIDConnectClientException;

class OidcClient extends OpenIDConnectClient
{
    public const ALLOWED_ALGORITHMS = ['RS256', 'RS384', 'RS512', 'PS256', 'PS512'];

    protected bool $bypassCache = false;

    /**
     * Validate an access token issued by the provider and return its claims.
     *
     * The signature is checked against the provider's JWKS (symmetric and
     * unsigned tokens are rejected), then iss, aud, exp and nbf.
     */
    public function validateAccessToken(string $jwt): ?object
    {
        $header = $this->decodeJWT($jwt, 0);

        if (! in_array($header->alg ?? null, static::ALLOWED_ALGORITHMS, true) || ! $this->verifySignatureWithKeyRefresh($jwt)) {
            return null;
        }

        $claims = $this->decodeJWT($jwt, 1);

        if (! is_object($claims)) {
            return null;
        }

        $now = time();
        $leeway = (int) config('oidc.leeway', 60);

        $valid_issuer = rtrim((string) ($claims->iss ?? ''), '/') === rtrim($this->getIssuer(), '/');
        $valid_audience = in_array($this->getClientID(), (array) ($claims->aud ?? []), true);
        $not_expired = isset($claims->exp) && is_numeric($claims->exp) && $claims->exp >= $now - $leeway;
        $active = ! isset($claims->nbf) || $claims->nbf <= $now + $leeway;

        return ($valid_issuer && $valid_audience && $not_expired && $active) ? $claims : null;
    }

    /**
     * On an unknown signing key, refetch the JWKS (at most once a minute) so
     * rotated provider keys work without waiting for the cache to expire. The
     * cached keys are only replaced when the refetch succeeds.
     */
    protected function verifySignatureWithKeyRefresh(string $jwt): bool
    {
        try {
            return $this->verifyJWTSignature($jwt);
        } catch (OpenIDConnectClientException $e) {
            if (! Str::startsWith($e->getMessage(), 'Unable to find a key') || ! Cache::add('oidc.jwks_refreshed', true, 60)) {
                throw $e;
            }

            $this->bypassCache = true;

            try {
                return $this->verifyJWTSignature($jwt);
            } finally {
                $this->bypassCache = false;
            }
        }
    }

    /**
     * Fetch discovery and JWKS documents over https only (redirects included)
     * and cache them so each API request does not hit the provider.
     */
    protected function fetchURL(string $url, string $post_body = null, array $headers = [])
    {
        if (parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new OpenIDConnectClientException('OIDC provider URLs must use https: '.$url);
        }

        if ($post_body !== null) {
            throw new OpenIDConnectClientException('OIDC token endpoint requests are not supported');
        }

        $key = 'oidc.'.sha1($url);

        if (! $this->bypassCache && $cached = Cache::get($key)) {
            $this->responseCode = 200;

            return $cached;
        }

        $response = Http::timeout((int) config('oidc.timeout', 5))
            ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https']]])
            ->get($url);

        $this->responseCode = $response->status();
        $body = $response->body();

        if ($response->ok() && is_object(json_decode($body))) {
            Cache::put($key, $body, config('oidc.cache_ttl', 3600));
        }

        return $body;
    }
}
