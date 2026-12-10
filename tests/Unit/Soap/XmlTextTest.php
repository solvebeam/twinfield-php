<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Tests\Unit\Soap;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SolveBeam\Twinfield\Soap\XmlText;

final class XmlTextTest extends TestCase
{
    public function testAcceptsTabsNewlinesAndAnyUnicodeCharacter(): void
    {
        self::assertSame("tab\tand\nnewline é 😀", XmlText::check("tab\tand\nnewline é 😀", '<name>'));
    }

    public function testRefusesAControlCharacter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            '<name> has a character that XML does not allow: U+0001 at byte 3 of "Bad\u0001name".',
        );

        XmlText::check("Bad\x01name", '<name>');
    }

    public function testRefusesInvalidUtf8(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('<name> is not valid UTF-8');

        XmlText::check("caf\xE9", '<name>');
    }
}
