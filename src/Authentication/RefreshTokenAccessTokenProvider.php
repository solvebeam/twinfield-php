<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Authentication;

use Closure;
use DateTimeImmutable;
use Psr\Cache\CacheItemPoolInterface;
use SolveBeam\Twinfield\OAuth2\Provider\AbstractTwinfieldProvider;
use SolveBeam\Twinfield\Organisation\Organisation;

/**
 * Gets access tokens with an OAuth refresh token and refreshes them when
 * they expire. Pass a PSR-6 cache to share access tokens between requests.
 *
 * The cluster URL, the organisation and the user code come from the access token validation,
 * which it calls once per new access token.
 *
 *   $tokens = new RefreshTokenAccessTokenProvider(
 *       new Twinfield(['clientId' => …, 'clientSecret' => …, 'redirectUri' => …]),
 *       refreshToken: $storedRefreshToken,
 *       cache: $cachePool,
 *   );
 *
 * The provider is the `Twinfield` provider of `solvebeam/oauth2-twinfield`, or another provider of
 * Twinfield access tokens that extends `AbstractTwinfieldProvider`.
 *
 * Twinfield may return a new refresh token on refresh. Store it if you persist refresh tokens
 * yourself: pass `onRefreshToken`, which is called with the new token before the access token is
 * used, or read it with refreshToken().
 *
 *   $tokens = new RefreshTokenAccessTokenProvider(
 *       $provider,
 *       refreshToken: $storedRefreshToken,
 *       onRefreshToken: static fn (string $token) => $store->save($token),
 *   );
 */
final class RefreshTokenAccessTokenProvider implements InvalidatableAccessTokenProvider
{
    /** Refresh this many seconds before the access token expires. */
    private const int EXPIRY_MARGIN = 60;

    /** @var array{token: string, expires: int, clusterUrl: string, userCode: string, organisationId: string, organisationCode: string}|null */
    private ?array $current = null;

    /** The access token Twinfield refused: not taken from the cache again. */
    private ?string $rejected = null;

    /**
     * @param (Closure(string): void)|null $onRefreshToken Called with the new refresh token when Twinfield rotates it.
     */
    public function __construct(
        private readonly AbstractTwinfieldProvider $provider,
        private string $refreshToken,
        private readonly ?CacheItemPoolInterface $cache = null,
        private readonly ?Closure $onRefreshToken = null,
    ) {
    }

    public function accessToken(): string
    {
        return $this->current()['token'];
    }

    public function clusterUrl(): string
    {
        return $this->current()['clusterUrl'];
    }

    public function userCode(): string
    {
        return $this->current()['userCode'];
    }

    public function organisation(): Organisation
    {
        $current = $this->current();

        return new Organisation($current['organisationId'], $current['organisationCode']);
    }

    public function refreshToken(): string
    {
        return $this->refreshToken;
    }

    /**
     * Forget an access token that Twinfield refused before it expired: the next call refreshes,
     * unless the cache has a newer access token of another process.
     */
    public function invalidate(string $accessToken): void
    {
        $this->rejected = $accessToken;

        if ($this->current !== null && $this->current['token'] === $accessToken) {
            $this->current = null;
        }
    }

    /**
     * @return array{
     *     token: string,
     *     expires: int,
     *     clusterUrl: string,
     *     userCode: string,
     *     organisationId: string,
     *     organisationCode: string,
     * }
     */
    private function current(): array
    {
        if ($this->current !== null && $this->isValid($this->current)) {
            return $this->current;
        }

        $usedRefreshToken = $this->refreshToken;
        $cached = $this->cache?->getItem($this->cacheKey($usedRefreshToken));
        $value = $cached?->get();

        if (
            $cached !== null
            && $cached->isHit()
            && is_array($value)
            && $this->isValid($value)
            && $value['token'] !== $this->rejected
        ) {
            /** @var array{token: string, expires: int, clusterUrl: string, userCode: string, organisationId: string, organisationCode: string} $value */
            return $this->current = $value;
        }

        $token = $this->provider->getAccessToken('refresh_token', ['refresh_token' => $usedRefreshToken]);
        $validation = $this->provider->getAccessTokenValidation($token);

        $current = [
            'token' => $token->getToken(),
            'expires' => $token->getExpires() ?? $validation->exp,
            'clusterUrl' => rtrim($validation->clusterUrl, '/'),
            'userCode' => $validation->organisationUserCode,
            'organisationId' => $validation->organisationId,
            'organisationCode' => $validation->organisationCode,
        ];

        $newRefreshToken = $token->getRefreshToken();

        if ($newRefreshToken !== null && $newRefreshToken !== '' && $newRefreshToken !== $usedRefreshToken) {
            $this->refreshToken = $newRefreshToken;

            if ($this->onRefreshToken !== null) {
                ($this->onRefreshToken)($newRefreshToken);
            }
        }

        if ($this->cache !== null) {
            // Under the old and the new refresh token: other processes may still hold the old one.
            foreach (array_unique([$usedRefreshToken, $this->refreshToken]) as $refreshToken) {
                $item = $this->cache->getItem($this->cacheKey($refreshToken));
                $item->set($current);
                $item->expiresAt(new DateTimeImmutable('@' . $current['expires']));
                $this->cache->save($item);
            }
        }

        return $this->current = $current;
    }

    /**
     * @param array<mixed> $value
     */
    private function isValid(array $value): bool
    {
        return is_string($value['token'] ?? null)
            && is_string($value['clusterUrl'] ?? null)
            // Cache entries of older versions have no user code or organisation; they are refreshed.
            && is_string($value['userCode'] ?? null)
            && is_string($value['organisationId'] ?? null)
            && is_string($value['organisationCode'] ?? null)
            && is_int($value['expires'] ?? null)
            && $value['expires'] - self::EXPIRY_MARGIN > time();
    }

    private function cacheKey(string $refreshToken): string
    {
        // PSR-6 keys allow A-Z, a-z, 0-9, _ and . only; never use the token itself.
        return 'twinfield.access_token.' . hash('sha256', $refreshToken);
    }
}
