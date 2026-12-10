<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Soap;

use InvalidArgumentException;

/**
 * Checks text before it goes into a request: XML 1.0 does not allow control characters other than
 * tab and newlines, and DOM writes them as character references that Twinfield refuses, for the
 * whole (bulk) request.
 *
 * @internal
 */
final class XmlText
{
    /**
     * @param string $where Where the text goes, for the exception, e.g. `<name>`.
     *
     * @throws InvalidArgumentException When the text is not valid UTF-8 or has a character that XML does not allow.
     */
    public static function check(string $value, string $where): string
    {
        $found = preg_match(
            '~[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]~u',
            $value,
            $match,
            PREG_OFFSET_CAPTURE,
        );

        if ($found === false) {
            throw new InvalidArgumentException(sprintf('%s is not valid UTF-8: %s.', $where, json_encode(
                mb_convert_encoding($value, 'UTF-8', 'UTF-8'),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            )));
        }

        if ($found === 1) {
            throw new InvalidArgumentException(sprintf(
                '%s has a character that XML does not allow: U+%04X at byte %d of %s.',
                $where,
                mb_ord($match[0][0], 'UTF-8'),
                $match[0][1],
                json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ));
        }

        return $value;
    }
}
