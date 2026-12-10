<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield;

use Throwable;

/**
 * Implemented by every exception this library throws itself, so one `catch (TwinfieldException)` catches them all.
 * Invalid input still throws the `InvalidArgumentException` of PHP.
 */
interface TwinfieldException extends Throwable
{
}
