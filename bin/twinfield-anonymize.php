<?php

/**
 * Turns recorded responses (tests/Fixtures/raw, gitignored) into anonymized
 * fixtures in a checkout of the twinfield-fixtures repository: XML in soap/, JSON of the REST API in rest/.
 * The checkout is next to this repository (../twinfield-fixtures), or in TWINFIELD_FIXTURES_DIR.
 *
 * Usage:
 *   composer twinfield:anonymize                # all recordings
 *   composer twinfield:anonymize -- search-dim  # only recordings starting with this name
 */

declare(strict_types=1);

use SolveBeam\Twinfield\Tests\Support\Config;
use SolveBeam\Twinfield\Tests\Support\Fixtures\JsonAnonymizer;
use SolveBeam\Twinfield\Tests\Support\Fixtures\XmlAnonymizer;

require dirname(__DIR__) . '/vendor/autoload.php';

$config = Config::load();
$rawDir = dirname(__DIR__) . '/tests/Fixtures/raw';
$fixturesDir = $config->get('TWINFIELD_FIXTURES_DIR') ?? dirname(__DIR__, 2) . '/twinfield-fixtures';
$filter = $argv[1] ?? '';

if (!is_dir($fixturesDir . '/soap') || !is_dir($fixturesDir . '/rest')) {
    echo sprintf('No checkout of twinfield-fixtures in %s.', $fixturesDir), PHP_EOL;
    echo 'Clone https://github.com/solvebeam/twinfield-fixtures there, or set TWINFIELD_FIXTURES_DIR.', PHP_EOL;
    exit(1);
}

$files = array_merge(
    glob($rawDir . '/' . $filter . '*.xml') ?: [],
    glob($rawDir . '/' . $filter . '*.json') ?: [],
);

echo sprintf('Found %d recording(s) in %s', count($files), $rawDir), PHP_EOL;

if ($files === []) {
    echo 'Record first: TWINFIELD_RECORD=1 composer test:live', PHP_EOL;
    exit(0);
}

$anonymizer = XmlAnonymizer::fromConfigDir($config->configDir);
$jsonAnonymizer = new JsonAnonymizer($anonymizer);
$written = 0;
$failed = 0;

foreach ($files as $index => $file) {
    $name = basename($file);
    $before = $anonymizer->replacedCount();

    $isJson = str_ends_with($name, '.json');

    try {
        $contents = (string) file_get_contents($file);
        $anonymized = $isJson ? $jsonAnonymizer->anonymize($contents) : $anonymizer->anonymize($contents);
    } catch (RuntimeException $exception) {
        echo sprintf('[%d/%d] %s: failed, %s', $index + 1, count($files), $name, $exception->getMessage()), PHP_EOL;
        $failed++;

        continue;
    }

    file_put_contents($fixturesDir . ($isJson ? '/rest/' : '/soap/') . $name, $anonymized);
    $written++;

    echo sprintf(
        '[%d/%d] %s: written, %d value(s) replaced',
        $index + 1,
        count($files),
        $name,
        $anonymizer->replacedCount() - $before,
    ), PHP_EOL;
}

echo PHP_EOL, 'Values kept as is (check that none of these is real business data):', PHP_EOL;

foreach ($anonymizer->keptValues() as $value => $count) {
    echo sprintf('  %4dx  %s', $count, mb_strimwidth((string) $value, 0, 80, '…')), PHP_EOL;
}

echo PHP_EOL, sprintf(
    'Done: %d written, %d failed. Review with: git -C %s diff',
    $written,
    $failed,
    escapeshellarg($fixturesDir),
), PHP_EOL;

exit($failed > 0 ? 1 : 0);
