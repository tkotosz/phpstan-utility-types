<?php

declare(strict_types=1);

// Each `// error: <identifier>: <reason>` expects that error, with that reason as its tip, on the
// next line of code (comments and PHPDoc skipped); MisuseTest fails on any other error.

namespace Pipeline\PHPStan\UtilityTypes\Tests\Misuse;

/** @template T */
final class Future {}

final class User {}

// error: parameter.unresolvableType: Exclude<T, U> takes 2 type arguments, 1 given.
/** @param Exclude<int> $x */
function excludeOne(mixed $x): void {}

// error: parameter.unresolvableType: IntersectionOf<T> takes 1 type argument, 2 given.
/** @param IntersectionOf<array{}, int> $x */
function intersectionOfTwo(mixed $x): void {}

// error: parameter.unresolvableType: TemplateTypes<T, Class, 'Name'> takes 3 type arguments, 2 given.
/** @param TemplateTypes<array{}, Future> $x */
function templateTypesTwo(mixed $x): void {}

// error: parameter.unresolvableType: IntersectionOf<T> takes an array as T, int given.
/** @param IntersectionOf<int> $x */
function intersectionOfInt(mixed $x): void {}

final class Holder
{
    // error: property.unresolvableType: TemplateTypes<T, Pipeline\PHPStan\UtilityTypes\Tests\Misuse\Future, 'T'> takes an array as T, int given.
    /** @var TemplateTypes<int, Future, 'T'> */
    public mixed $futures;
}

// error: parameter.unresolvableType: TemplateTypes<T, Pipeline\PHPStan\UtilityTypes\Tests\Misuse\Future, 'T'>: every value of T must be a Pipeline\PHPStan\UtilityTypes\Tests\Misuse\Future, Pipeline\PHPStan\UtilityTypes\Tests\Misuse\User given.
/** @param TemplateTypes<array{a: User}, Future, 'T'> $x */
function notFutureInShape(mixed $x): void {}

// error: parameter.unresolvableType: TemplateTypes<T, Pipeline\PHPStan\UtilityTypes\Tests\Misuse\Future, 'T'>: every value of T must be a Pipeline\PHPStan\UtilityTypes\Tests\Misuse\Future, Pipeline\PHPStan\UtilityTypes\Tests\Misuse\User given.
/** @param TemplateTypes<array<string, User>, Future, 'T'> $x */
function notFutureInArray(mixed $x): void {}

// error: parameter.unresolvableType: TemplateTypes<T, Class, 'Name'> takes one class as Class, int given.
/** @param TemplateTypes<array{}, int, 'T'> $x */
function classNotAClass(mixed $x): void {}

// error: parameter.unresolvableType: TemplateTypes<T, Class, 'Name'>: class Pipeline\PHPStan\UtilityTypes\Tests\Misuse\Nope not found.
/** @param TemplateTypes<array{}, Nope, 'T'> $x */
function classNotFound(mixed $x): void {}

// error: parameter.unresolvableType: TemplateTypes<T, Class, 'Name'> takes the template's name as a string literal as 'Name', 1 given.
/** @param TemplateTypes<array{}, Future, 1> $x */
function nameNotAString(mixed $x): void {}

// error: return.unresolvableType: TemplateTypes<T, Class, 'Name'>: Pipeline\PHPStan\UtilityTypes\Tests\Misuse\Future has no template type X.
/**
 * Checked where it is written, though T is known only at a call.
 *
 * @template T of array<string, Future<mixed>>
 * @param T $futures
 * @return TemplateTypes<T, Future, 'X'>
 */
function unknownTemplate(array $futures): mixed { return []; }

/**
 * Worked out at each call: reported at the call that gives it no array.
 *
 * @template T
 * @param T $values
 * @return IntersectionOf<T>
 */
function intersect(mixed $values): mixed { return $values; }

/** @return list<mixed> */
function calls(): array
{
    return [
        // error: function.unresolvableReturnType: IntersectionOf<T> takes an array as T, int given.
        intersect(5),
        intersect(['a' => 5]),
    ];
}
