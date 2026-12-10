<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes\Tests\Exclude;

use function PHPStan\Testing\assertType;

interface Problem {}
final class InvalidEmail implements Problem {}
final class Taken implements Problem {}
final class Broken implements Problem {}
enum Suit { case Hearts; case Spades; case Clubs; }

/** @param Exclude<InvalidEmail|Taken|Broken, InvalidEmail> $x */
function one($x): void { assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Broken|Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Taken', $x); }

/** @param Exclude<InvalidEmail|Taken, Problem> $x a parent removes its subtypes */
function all($x): void { assertType('*NEVER*', $x); }

/** @param Exclude<Problem, InvalidEmail> $x a member only partly excluded stays */
function partly($x): void { assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Problem', $x); }

/** @param Exclude<int|string|null, null> $x */
function scalars($x): void { assertType('int|string', $x); }

/** @param Exclude<bool, false> $x bool taken as true|false */
function boolean($x): void { assertType('true', $x); }

/** @param Exclude<Suit, Suit::Hearts> $x an enum taken as its cases */
function cases($x): void { assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Suit::Clubs|Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Suit::Spades', $x); }

/**
 * @template T
 * @param T $x
 * @return Exclude<T, null>
 */
function notNull(mixed $x): mixed { return $x; }

function generic(?int $maybe): void { assertType('int', notNull($maybe)); }

/**
 * @template TErr of Problem
 */
final class Errors
{
    /**
     * @template THandled of Problem
     * @param callable(THandled): void $handler
     * @return Errors<Exclude<TErr, THandled>>
     */
    public function handle(callable $handler): self { return $this; }
}

/** @param Errors<InvalidEmail|Taken|Broken> $errors */
function handlers(Errors $errors): void
{
    assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Errors<Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Broken|Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Taken>', $errors->handle(static function (InvalidEmail $e): void {}));
    assertType('Tkotosz\PHPStan\UtilityTypes\Tests\Exclude\Errors<*NEVER*>', $errors->handle(static function (InvalidEmail|Taken $e): void {})->handle(static function (Broken $e): void {}));
}
