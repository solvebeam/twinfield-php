<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Soap;

use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use SolveBeam\Twinfield\TwinfieldException;
use Throwable;

/**
 * Twinfield answered HTTP 401 Unauthorized or 403 Forbidden without a SOAP fault.
 *
 * When the response does contain a SOAP fault, a SoapFaultException is thrown
 * instead, e.g. a ClassicServiceFaultException with ErrorCode::TokenInvalid in `errorCode`.
 *
 * @see https://developers.twinfield.com/documentation/api/types/guidelines
 */
final class AccessDeniedException extends RuntimeException implements TwinfieldException
{
    public function __construct(
        string $message,
        /** 401 or 403. */
        public readonly int $status,
        /** The `WWW-Authenticate` challenge, e.g. `Bearer error="invalid_token"`; null when there is none. */
        public readonly ?string $wwwAuthenticate = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    /**
     * @param ?string $hint What to check, added to the message, e.g. the scope of a REST operation.
     *
     * @internal
     */
    public static function fromHttpResponse(
        ResponseInterface $response,
        ?Throwable $previous = null,
        ?string $hint = null,
    ): self {
        // HTTP/2 responses have no reason phrase.
        $message = sprintf(
            'Twinfield denied access (HTTP %s).',
            trim($response->getStatusCode() . ' ' . $response->getReasonPhrase()),
        );

        // OAuth2 bearer errors, e.g. `Bearer error="invalid_token"`.
        $challenge = $response->getHeaderLine('WWW-Authenticate');

        if ($challenge !== '') {
            $message .= ' ' . $challenge;
        }

        if ($hint !== null) {
            $message .= ' ' . $hint;
        }

        return new self($message, $response->getStatusCode(), $challenge === '' ? null : $challenge, $previous);
    }
}
