<?php

declare(strict_types=1);

namespace App\Tests\Qa;

use PHPUnit\Framework\TestCase;

/**
 * Runs one sniff of qa/phpcs.xml.dist on a code snippet.
 * "<?php\n" is prepended, so line 1 of the report is the snippet's first line.
 */
abstract class SniffTestCase extends TestCase
{
    /**
     * @return list<int> lines with an error, one entry per error
     */
    protected function errorLines(string $sniff, string $code): array
    {
        return \array_column($this->messages(sniff: $sniff, code: $code), 'line');
    }

    /**
     * @return list<array{line: int, source: string}>
     */
    protected function messages(string $sniff, string $code): array
    {
        $output = $this->runTool(binary: 'phpcs', sniff: $sniff, code: $code, extra: ['--report=json', '-q']);

        /** @var array{files: array<string, array{messages: list<array{line: int, source: string}>}>} $report */
        $report = \json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
        $messages = [];

        foreach ($report['files'] as $file) {
            foreach ($file['messages'] as $message) {
                $messages[] = ['line' => $message['line'] - 1, 'source' => $message['source']];
            }
        }

        return $messages;
    }

    /**
     * The snippet after phpcbf, without the "<?php\n" line.
     */
    protected function fixed(string $sniff, string $code): string
    {
        $output = $this->runTool(binary: 'phpcbf', sniff: $sniff, code: $code, extra: ['-q']);

        return (string)\preg_replace('/^<\?php\n/', '', $output);
    }

    /**
     * @param list<string> $extra
     */
    private function runTool(string $binary, string $sniff, string $code, array $extra): string
    {
        $root = \dirname(__DIR__, 2);
        $command = [
            $root . '/vendor/bin/' . $binary,
            '--standard=' . $root . '/qa/phpcs.xml.dist',
            '--sniffs=' . $sniff,
            '--no-cache',
            ...$extra,
            '-',
        ];

        $process = \proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        \fwrite($pipes[0], "<?php\n" . $code);
        \fclose($pipes[0]);
        $output = (string)\stream_get_contents($pipes[1]);
        \fclose($pipes[1]);
        \fclose($pipes[2]);
        \proc_close($process);

        return $output;
    }
}
