<?php

declare(strict_types=1);

namespace Pipeline\PHPStan\UtilityTypes\Tests\IntersectionOf;

use function PHPStan\Testing\assertType;

interface HasId {}
interface HasName {}
final class Request implements HasId, HasName {}

/** @param IntersectionOf<array{a: HasId, b: HasName}> $x */
function both($x): void { assertType('Pipeline\PHPStan\UtilityTypes\Tests\IntersectionOf\HasId&Pipeline\PHPStan\UtilityTypes\Tests\IntersectionOf\HasName', $x); }

/** @param IntersectionOf<array{a: Request, b: HasId}> $x a subtype beside its parent: the subtype (a union would give the parent) */
function subtype($x): void { assertType('Pipeline\PHPStan\UtilityTypes\Tests\IntersectionOf\Request', $x); }

/** @param IntersectionOf<array{}> $x no values: nothing to agree with, so anything */
function none($x): void { assertType('mixed', $x); }

/** @template-contravariant T what it takes */
final class Wants {}

/**
 * @template TParts of array<string, Wants<never>>
 * @param TParts $parts
 * @return IntersectionOf<TemplateTypes<TParts, Wants, 'T'>>
 */
function needs(array $parts): mixed { throw new \LogicException(); }

/**
 * @param Wants<Request> $a
 * @param Wants<HasId> $b
 */
function generic(Wants $a, Wants $b): void
{
    // what every one of them wants
    assertType('Pipeline\PHPStan\UtilityTypes\Tests\IntersectionOf\Request', needs(['a' => $a, 'b' => $b]));
}
