<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenID Connect
    |--------------------------------------------------------------------------
    |
    | API requests may authenticate with an access token (Authorization:
    | Bearer <jwt>) issued by this provider. Tokens are validated against the
    | provider's JWKS and must carry a verified email of an existing user.
    |
    */

    'issuer' => env('OIDC_ISSUER'),

    'client_id' => env('OIDC_CLIENT_ID'),

    'client_secret' => env('OIDC_CLIENT_SECRET'),

    'email_claim' => env('OIDC_EMAIL_CLAIM', 'email'),

    'leeway' => (int) env('OIDC_LEEWAY', 60),

    'cache_ttl' => (int) env('OIDC_CACHE_TTL', 3600),

    'timeout' => (int) env('OIDC_TIMEOUT', 5),

];
