<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Authentication;

use RuntimeException;
use SolveBeam\Twinfield\TwinfieldException;

/**
 * The access token provider gave a cluster URL that the access token must not be sent to: not
 * `https` on `twinfield.com` or a subdomain of it. Pass `isTrustedClusterUrl` to
 * `Twinfield::create()` to allow another one, e.g. a proxy.
 */
final class UntrustedClusterUrlException extends RuntimeException implements TwinfieldException
{
    public function __construct(
        public readonly string $clusterUrl,
    ) {
        parent::__construct(sprintf(
            'The access token is not sent to cluster URL "%s": not https on twinfield.com.'
            . ' Pass isTrustedClusterUrl to Twinfield::create() to allow it.',
            $clusterUrl,
        ));
    }
}
