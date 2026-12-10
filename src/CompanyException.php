<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield;

use LogicException;

/**
 * The company of the client cannot be used: the client has no company where one is needed, the company is not in the
 * offices of the user, or a Finder search in all companies has no single company. Like `CompanyError` in twinfield-js.
 */
final class CompanyException extends LogicException implements TwinfieldException
{
}
