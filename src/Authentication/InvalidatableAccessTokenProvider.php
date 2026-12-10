<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Authentication;

/**
 * An access token provider that can get another access token when Twinfield refuses one before
 * it expires, e.g. because it was revoked. On HTTP 401 or fault 354 (`TokenInvalid`) the client
 * calls invalidate() and sends the request once more with the next access token.
 */
interface InvalidatableAccessTokenProvider extends AccessTokenProvider
{
    /**
     * Forget this access token: accessToken() must not return it again.
     */
    public function invalidate(string $accessToken): void;
}
