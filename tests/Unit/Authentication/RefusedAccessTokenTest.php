<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Tests\Unit\Authentication;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use SolveBeam\Twinfield\Authentication\AccessTokenProvider;
use SolveBeam\Twinfield\Authentication\InvalidatableAccessTokenProvider;
use SolveBeam\Twinfield\Organisation\Organisation;
use SolveBeam\Twinfield\Soap\AccessDeniedException;
use SolveBeam\Twinfield\Soap\ClassicServiceFaultException;
use SolveBeam\Twinfield\Tests\Support\Http\ReplayClient;
use SolveBeam\Twinfield\Tests\Support\TestTokens;
use SolveBeam\Twinfield\Twinfield;

final class RefusedAccessTokenTest extends TestCase
{
    public function testSendsASoapRequestOnceMoreWithANewToken(): void
    {
        $tokens = $this->rotatingTokens();
        $http = new ReplayClient($this->unauthorized(), ReplayClient::response('processxml-list-offices'));

        $this->twinfield($tokens, $http)->processXml('<list><type>offices</type></list>');

        self::assertSame(['token-1'], $tokens->invalidated);
        self::assertSame(['token-1', 'token-2'], array_map($this->accessTokenOf(...), $http->requests));
    }

    public function testSendsOnceMoreOnFault354(): void
    {
        $tokens = $this->rotatingTokens();
        $http = new ReplayClient(
            ReplayClient::response('fault-guidelines-detail', 500),
            ReplayClient::response('processxml-list-offices'),
        );

        $this->twinfield($tokens, $http)->processXml('<list><type>offices</type></list>');

        self::assertSame('token-2', $this->accessTokenOf($http->requests[1]));
    }

    public function testSendsARestRequestOnceMore(): void
    {
        $tokens = $this->rotatingTokens();
        $http = new ReplayClient($this->unauthorized(), ReplayClient::raw(200, '{}'));

        $this->twinfield($tokens, $http)->rest('GET', '/organisations/{organisationId}/users');

        $authorization = static fn (RequestInterface $request): string => $request->getHeaderLine('Authorization');

        self::assertSame(['Bearer token-1', 'Bearer token-2'], array_map($authorization, $http->requests));
    }

    public function testTriesOnceMoreOnly(): void
    {
        $http = new ReplayClient($this->unauthorized(), $this->unauthorized());

        try {
            $this->twinfield($this->rotatingTokens(), $http)->processXml('<list/>');
            self::fail('Expected an AccessDeniedException.');
        } catch (AccessDeniedException) {
            self::assertCount(2, $http->requests);
        }
    }

    public function testDoesNotTryAgainFor403(): void
    {
        $tokens = $this->rotatingTokens();
        $http = new ReplayClient($this->unauthorized(403));

        try {
            $this->twinfield($tokens, $http)->processXml('<list/>');
            self::fail('Expected an AccessDeniedException.');
        } catch (AccessDeniedException) {
            self::assertSame([], $tokens->invalidated);
        }
    }

    public function testDoesNotTryAgainWithAProviderThatCannotInvalidate(): void
    {
        $http = new ReplayClient(ReplayClient::response('fault-guidelines-detail', 500));

        try {
            $this->twinfield(TestTokens::provider(), $http)->processXml('<list/>');
            self::fail('Expected a ClassicServiceFaultException.');
        } catch (ClassicServiceFaultException) {
            self::assertCount(1, $http->requests);
        }
    }

    private function twinfield(AccessTokenProvider $tokens, ReplayClient $http): Twinfield
    {
        $psr17 = new Psr17Factory();

        return Twinfield::create($tokens, $http, $psr17, $psr17);
    }

    private function unauthorized(int $status = 401): Response
    {
        return new Response($status, ['WWW-Authenticate' => 'Bearer error="invalid_token"']);
    }

    private function accessTokenOf(RequestInterface $request): string
    {
        preg_match('~<AccessToken>(.*?)</AccessToken>~', (string) $request->getBody(), $match);

        return $match[1] ?? '';
    }

    /**
     * @return InvalidatableAccessTokenProvider&object{invalidated: list<string>}
     */
    private function rotatingTokens(): InvalidatableAccessTokenProvider
    {
        return new class implements InvalidatableAccessTokenProvider {
            /** @var list<string> */
            public array $invalidated = [];

            private int $current = 1;

            public function accessToken(): string
            {
                return 'token-' . $this->current;
            }

            public function clusterUrl(): string
            {
                return 'https://example.twinfield.com';
            }

            public function userCode(): string
            {
                return 'JDOE';
            }

            public function organisation(): Organisation
            {
                return TestTokens::organisation();
            }

            public function invalidate(string $accessToken): void
            {
                $this->invalidated[] = $accessToken;
                $this->current++;
            }
        };
    }
}
