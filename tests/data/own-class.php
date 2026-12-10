<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes\Tests\OwnClass;

use function PHPStan\Testing\assertType;

/**
 * A project's own class of the same name: it keeps its meaning.
 *
 * @template T
 */
final class Extract {}

/** @param Extract<int> $x */
function own($x): void { assertType('Tkotosz\PHPStan\UtilityTypes\Tests\OwnClass\Extract<int>', $x); }

/** @param Exclude<int|null, null> $x no class of that name here: the utility type */
function utility($x): void { assertType('int', $x); }
