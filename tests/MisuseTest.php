<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes\Tests;

use PHPUnit\Framework\TestCase;

use function Safe\exec;
use function Safe\file;
use function Safe\preg_match;

/**
 * A misused type is reported, with the reason: runs `phpstan analyse` on tests/misuse/misuse.php
 * and compares its errors with the `// error: <identifier>: <reason>` comments there.
 */
final class MisuseTest extends TestCase
{
    private const string FIXTURE = __DIR__ . '/misuse/misuse.php';
    private const string CONFIG = __DIR__ . '/misuse/phpstan.neon';

    public function testEveryMisuseIsReportedWithItsReason(): void
    {
        self::assertSame(self::expectedErrors(), self::reportedErrors());
    }

    /** @return list<string> "line identifier: reason", from the comments in the fixture */
    private static function expectedErrors(): array
    {
        $lines = file(self::FIXTURE, FILE_IGNORE_NEW_LINES);
        $expected = [];
        $pending = [];
        foreach ($lines as $i => $line) {
            $line = trim($line);
            if (preg_match('~^// error: (\S+): (.+)$~', $line, $match) === 1) {
                self::assertArrayHasKey(2, $match); // Safe's preg_match() doesn't tell PHPStan the groups
                $pending[] = $match[1] . ': ' . $match[2];
                continue;
            }
            if (
                $line === ''
                || str_starts_with($line, '//')
                || str_starts_with($line, '/**')
                || str_starts_with($line, '*')
            ) {
                continue;
            }
            // the next line of code: where the pending errors are expected
            foreach ($pending as $error) {
                $expected[] = ($i + 1) . ' ' . $error;
            }
            $pending = [];
        }

        return $expected;
    }

    /** @return list<string> "line identifier: reason", as PHPStan reports them */
    private static function reportedErrors(): array
    {
        $phpstan = escapeshellarg(\dirname(__DIR__) . '/vendor/bin/phpstan');
        $config = escapeshellarg(self::CONFIG);
        // a cached result would hide a change in the extension
        exec("$phpstan clear-result-cache --configuration $config 2>&1", $output, $exitCode);
        self::assertIsArray($output);
        self::assertContainsOnlyString($output);
        self::assertSame(0, $exitCode, implode("\n", $output));
        $output = [];
        exec("$phpstan analyse --configuration $config --error-format json --no-progress 2>/dev/null", $output);
        self::assertIsArray($output);
        self::assertContainsOnlyString($output);
        $json = implode("\n", $output);

        /**
         * @var array{
         *     totals: array{errors: int},
         *     files: array<string, array{messages: list<array{line: int, identifier: string, tip?: string}>}>,
         * } $result
         */
        $result = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(0, $result['totals']['errors'], 'PHPStan failed outside the fixture: ' . $json);

        $reported = [];
        foreach ($result['files'] as $file) {
            foreach ($file['messages'] as $message) {
                $reported[] = $message['line'] . ' ' . $message['identifier'] . ': '
                    . ($message['tip'] ?? '(no reason)');
            }
        }

        return $reported;
    }
}
