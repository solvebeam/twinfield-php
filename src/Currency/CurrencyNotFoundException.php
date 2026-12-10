<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Currency;

use RuntimeException;
use SolveBeam\Twinfield\TwinfieldException;

/**
 * The currency does not exist in the company.
 */
final class CurrencyNotFoundException extends RuntimeException implements TwinfieldException
{
    public function __construct(
        public readonly string $currencyCode,
    ) {
        parent::__construct(sprintf('Currency %s not found.', $currencyCode));
    }
}
