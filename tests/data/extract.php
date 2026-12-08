<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes\Tests\Extract;

use function PHPStan\Testing\assertType;

interface Problem {}
interface Answer {}
final class Taken implements Problem {}
final class Broken implements Problem {}
final class Page implements Answer {}

/** @param Extract<Page|Taken|Broken, Problem> $x the members that are U */
function errors($x): void { assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Extract\Broken|Tkotosz\PHPStan\UtilityTypes\Tests\Extract\Taken', $x); }

/** @param Extract<Answer|Taken, Problem> $x an interface only perhaps U (a class may implement both) is left out */
function perhaps($x): void { assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Extract\Taken', $x); }

/** @param Extract<Answer, Problem> $x none of them: never */
function none($x): void { assertType('*NEVER*', $x); }

/** @param Extract<int|string|null, null> $x */
function scalars($x): void { assertType('null', $x); }

/**
 * @template T
 * @param T $x
 * @return Extract<T, Problem>
 */
function problemsIn(mixed $x): mixed { return $x; }

function generic(Answer|Taken $value): void { assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Extract\Taken', problemsIn($value)); }

/**
 * @template TErr of Problem
 */
final class Flow
{
    /**
     * @template TStep
     * @param callable(): TStep $step
     * @return Flow<TErr|Extract<TStep, Problem>>
     */
    public function then(callable $step): self { return $this; }
}

final class Save { public function __invoke(): Page|Taken|Broken { return new Page(); } }

/** @param Flow<Taken> $flow beside errors already there, as the union of the two */
function beside(Flow $flow): void { assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Extract\Flow<Tkotosz\PHPStan\UtilityTypes\Tests\Extract\Broken|Tkotosz\PHPStan\UtilityTypes\Tests\Extract\Taken>', $flow->then(new Save())); }
