<?php

declare(strict_types=1);

// Fails when the line coverage of src/ is below the minimum. PHPUnit 13 writes the report but has
// no option to fail on a threshold, so the gate reads the report here.
// Usage: php qa/coverage-threshold.php var/coverage/clover.xml 75

$clover = (string)($argv[1] ?? '');
$minimum = (float)($argv[2] ?? 0);

if (!\is_file($clover)) {
    \fwrite(\STDERR, \sprintf('No coverage report at "%s" — run the tests first.', $clover) . \PHP_EOL);

    exit(1);
}

\libxml_use_internal_errors(true);
$document = new \DOMDocument;

if (!$document->load($clover)) {
    \fwrite(\STDERR, \sprintf('"%s" could not be parsed as XML.', $clover) . \PHP_EOL);

    exit(1);
}

// The project totals: one <metrics> directly under <project>, after the per-file ones.
$nodes = new \DOMXPath($document)->query('/coverage/project/metrics');
$metrics = false !== $nodes
    ? $nodes->item(0)
    : null;

if (!$metrics instanceof \DOMElement) {
    \fwrite(\STDERR, \sprintf('"%s" carries no project metrics.', $clover) . \PHP_EOL);

    exit(1);
}

$statements = (int)$metrics->getAttribute('statements');
$covered = (int)$metrics->getAttribute('coveredstatements');
$coverage = 0 === $statements
    ? 0.0
    : $covered / $statements * 100;
$summary = \sprintf('%.2f%% of %d lines covered, minimum %.2f%%', $coverage, $statements, $minimum);

if ($coverage < $minimum) {
    \fwrite(\STDERR, $summary . \PHP_EOL);

    exit(1);
}

\fwrite(\STDOUT, $summary . \PHP_EOL);
