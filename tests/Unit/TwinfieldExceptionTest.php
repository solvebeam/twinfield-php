<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SolveBeam\Twinfield\TwinfieldException;
use SplFileInfo;
use Throwable;

final class TwinfieldExceptionTest extends TestCase
{
    public function testEveryExceptionOfTheLibraryImplementsTwinfieldException(): void
    {
        $source = dirname(__DIR__, 2) . '/src';
        $exceptions = [];

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = 'SolveBeam\\Twinfield\\' . str_replace(
                '/',
                '\\',
                substr($file->getPathname(), strlen($source) + 1, -4),
            );

            if (class_exists($class) && is_subclass_of($class, Throwable::class)) {
                $exceptions[] = $class;
            }
        }

        self::assertGreaterThan(40, count($exceptions));

        foreach ($exceptions as $class) {
            self::assertTrue(
                (new ReflectionClass($class))->implementsInterface(TwinfieldException::class),
                $class . ' does not implement TwinfieldException.',
            );
        }
    }
}
