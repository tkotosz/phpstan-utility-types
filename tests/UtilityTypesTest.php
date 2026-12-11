<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes\Tests;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function Safe\glob;

/** Each `assertType()` in tests/data, as PHPStan works it out with the extension. */
final class UtilityTypesTest extends TypeInferenceTestCase
{
    /** @return iterable<mixed> */
    public static function assertions(): iterable
    {
        foreach (glob(__DIR__ . '/data/*.php') as $file) {
            yield from self::gatherAssertTypes($file);
        }
    }

    #[DataProvider('assertions')]
    public function testTheTypeIsWorkedOut(string $assertType, string $file, mixed ...$args): void
    {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon'];
    }
}
