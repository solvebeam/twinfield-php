<?php

/**
 * Fails when the line coverage in a Clover report of PHPUnit is below a minimum, for CI:
 *
 *   php bin/twinfield-coverage-check.php clover.xml 85
 */

declare(strict_types=1);

$arguments = $_SERVER['argv'] ?? [];
$arguments = is_array($arguments) ? array_values(array_filter($arguments, is_string(...))) : [];
[, $file, $minimum] = $arguments + [null, null, null];

if ($file === null || $minimum === null || !is_numeric($minimum)) {
    fwrite(STDERR, 'Usage: php bin/twinfield-coverage-check.php <clover.xml> <minimum line coverage in %>' . PHP_EOL);
    exit(2);
}

$clover = simplexml_load_file($file);
$metrics = $clover === false ? null : ($clover->project->metrics ?? null);

if ($metrics === null) {
    fwrite(STDERR, sprintf('%s is not a Clover report.', $file) . PHP_EOL);
    exit(2);
}

$covered = (int) $metrics['coveredstatements'];
$total = (int) $metrics['statements'];
$coverage = $total === 0 ? 100.0 : 100 * $covered / $total;

printf('Line coverage: %.2f%% (%d of %d lines), minimum %s%%.' . PHP_EOL, $coverage, $covered, $total, $minimum);

exit($coverage >= (float) $minimum ? 0 : 1);
