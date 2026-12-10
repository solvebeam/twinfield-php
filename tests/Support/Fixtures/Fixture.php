<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Tests\Support\Fixtures;

use Composer\InstalledVersions;
use LogicException;

/**
 * Where the fixtures are: the anonymized responses of the SOAP API (`soap/`) and the REST API (`rest/`) come from
 * the solvebeam/twinfield-fixtures package, which the SDK for JavaScript shares.
 */
final class Fixture
{
    /**
     * The directory of the solvebeam/twinfield-fixtures package, without a trailing slash. Set
     * `TWINFIELD_FIXTURES_DIR` to a checkout of twinfield-fixtures to test fixtures that are not released yet.
     */
    public static function dir(): string
    {
        $dir = getenv('TWINFIELD_FIXTURES_DIR');

        if (is_string($dir) && $dir !== '') {
            return rtrim($dir, '/');
        }

        $path = InstalledVersions::getInstallPath('solvebeam/twinfield-fixtures');

        if ($path === null) {
            throw new LogicException('The fixtures are missing: install solvebeam/twinfield-fixtures.');
        }

        return rtrim($path, '/');
    }
}
