<?php

namespace Crater\Services\Oidc;

use Illuminate\Support\Facades\Cache;
use Jumbojett\OpenIDConnectClient;
use Jumbojett\OpenIDConnectClientException;

class OidcClient extends OpenIDConnectClient
{
    public const ALLOWED_ALGORITHMS = ['RS256', 'RS384', 'RS512', 'PS256', 'PS512'];

    /**
     * Validate an access token issued by the provider and return its claims.
     *
     * The signature is checked against the provider's JWKS (symmetric and
     * unsigned tokens are rejected), then iss, aud, exp and nbf.
     */
    public function validateAccessToken(string $jwt): ?object
    {
        $header = $this->decodeJWT($jwt, 0);

        if (! in_array($header->alg ?? null, static::ALLOWED_ALGORITHMS, true) || ! $this->verifyJWTSignature($jwt)) {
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
     * Cache discovery and JWKS documents so each API request does not hit the provider.
     */
    protected function fetchURL(string $url, string $post_body = null, array $headers = [])
    {
        if (parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new OpenIDConnectClientException('OIDC provider URLs must use https: '.$url);
        }

        if ($post_body !== null) {
            return parent::fetchURL($url, $post_body, $headers);
        }

        $key = 'oidc.'.sha1($url);

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $response = parent::fetchURL($url, $post_body, $headers);

        if (is_string($response) && $this->getResponseCode() === 200) {
            Cache::put($key, $response, config('oidc.cache_ttl', 3600));
        }

        return $response;
    }
}
