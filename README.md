# tkotosz/phpstan-utility-types

[![License](https://poser.pugx.org/tkotosz/phpstan-utility-types/license)](https://packagist.org/packages/tkotosz/phpstan-utility-types)
[![Latest Stable Version](https://poser.pugx.org/tkotosz/phpstan-utility-types/version)](https://packagist.org/packages/tkotosz/phpstan-utility-types)
[![CI](https://github.com/tkotosz/phpstan-utility-types/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/phpstan-utility-types/actions/workflows/ci.yml)

A PHPStan extension with four PHPDoc types that compute a type from other types, in the spirit
of TypeScript's utility types:

| Type                              | Gives                                                                      |
| --------------------------------- | -------------------------------------------------------------------------- |
| `Exclude<T, U>`                   | the union `T` without its members that are `U`                             |
| `Extract<T, U>`                   | the members of the union `T` that are `U`                                  |
| `TemplateTypes<T, Class, 'Name'>` | the array `T` with each value replaced by its template type `Name` of `Class` |
| `IntersectionOf<T>`               | the intersection of the values of the array `T`                            |

All four work with generics: each is worked out at the call, once the template types are known.

## Why

PHPStan's own `key-of<T>`, `value-of<T>` and `template-type<T, Class, 'Name'>` compute a type
from one type. They cannot remove members from a union, map every value of an array, or intersect
values.

A conditional type does not fill the first gap when both sides are template types. With
`TErr` = `A|B` and `THandled` = `A`, the conditional below keeps `A|B`, where `Exclude` gives `B`:

```php
/** @return Errors<(TErr is THandled ? never : TErr)> */   // Errors<A|B>
/** @return Errors<Exclude<TErr, THandled>> */             // Errors<B>
```

## Exclude

`Exclude<T, U>` is the union `T` without its members that are `U`:

- a member that is a subtype of `U` is removed too: `Exclude<InvalidEmail|Taken, Problem>` is
  `never` when both implement `Problem`;
- a member only partly `U` stays: `Exclude<Problem, InvalidEmail>` is `Problem`;
- `bool` counts as `true|false` and an enum as the union of its cases: `Exclude<bool, false>` is
  `true`, `Exclude<Suit, Suit::Hearts>` is `Suit::Spades|Suit::Clubs`;
- when nothing is left, it is `never`.

```php
/**
 * @template TErr of Problem
 */
final class Errors
{
    /**
     * Handles some of the errors: the rest are still there.
     *
     * @template THandled of Problem
     * @param callable(THandled): void $handler
     * @return Errors<Exclude<TErr, THandled>>
     */
    public function handle(callable $handler): self { … }
}

/** @param Errors<InvalidEmail|Taken|Broken> $errors */
function report(Errors $errors): void
{
    $errors->handle(static function (InvalidEmail $e): void { … });      // Errors<Taken|Broken>
}
```

## Extract

`Extract<T, U>` is the counterpart of `Exclude<T, U>`: the members of the union `T` that are `U`.
Together they split `T`.

- a member that is a subtype of `U` is kept: `Extract<Page|Taken, Problem>` is `Taken` when it
  implements `Problem`;
- a member only perhaps `U` is left out: with `Answer` an interface, `Extract<Answer|Taken,
  Problem>` is `Taken`. A class could implement both interfaces, but a value typed `Answer` is
  not taken for a `Problem`. A conditional type (`T is Problem ? T : never`) gives
  `Answer&Problem` for it instead;
- `bool` and enums count as unions, as for `Exclude`: `Extract<bool, true>` is `true`;
- when none is, it is `never`.

```php
/**
 * The errors a call can give: the members of what it returns that are problems.
 *
 * @template TResult
 * @param callable(): TResult $call
 * @return Extract<TResult, Problem>
 */
function problemsOf(callable $call): mixed { … }
```

## TemplateTypes

`TemplateTypes<T, Class, 'Name'>` is the array `T` with each value replaced by its template type
`Name` of `Class`. The keys are kept, optional keys included. It is what `template-type<…>` does
for one type, done for every value of an array. An array of unknown keys (`array<string,
Future<int>>`) gives `array<string, int>`.

```php
/**
 * Waits for every future: their values by the same keys.
 *
 * @template TFutures of array<string, Future<mixed>>
 * @param TFutures $futures
 * @return TemplateTypes<TFutures, Future, 'T'>
 */
function await(array $futures): array { … }

await(['user' => $user, 'orders' => $orders]);   // array{user: User, orders: Orders}
```

## IntersectionOf

`IntersectionOf<T>` is the intersection of the values of the array `T`: what `value-of<T>` gives
as a union, as an intersection. `IntersectionOf<array{a: HasId, b: HasName}>` is
`HasId&HasName`.

Together with `TemplateTypes`, it gives what several generic objects accept at once:

```php
/** @template-contravariant T the subject it checks */
interface Check
{
    /** @param T $subject */
    public function passes(mixed $subject): bool;
}

/**
 * One check made of several: its subject must suit every one of them.
 *
 * @template TChecks of array<string, Check<never>>
 * @param TChecks $checks
 * @return Checks<IntersectionOf<TemplateTypes<TChecks, Check, 'T'>>>
 */
function allOf(array $checks): Checks { … }

allOf(['id' => $hasIdCheck, 'name' => $hasNameCheck]);   // Checks<HasId&HasName>
```

The bound `Check<never>` accepts every `Check` only because `T` is contravariant: a check of any
subject can check `never`.

## Installation

```sh
composer require --dev tkotosz/phpstan-utility-types
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) it is picked up
automatically. Otherwise include it in your PHPStan configuration:

```yaml
includes:
    - vendor/tkotosz/phpstan-utility-types/extension.neon
```

Requires PHP 8.4 or later and PHPStan 2.4 or later.

## Mistakes

A misused type is reported, with the reason as the error's tip. Most types are written without
template types; they are worked out where they are written, and reported there:

```text
 ------ ----------------------------------------------------------------------
  Line   src/Orders.php
 ------ ----------------------------------------------------------------------
  12     PHPDoc tag @param for parameter $x contains unresolvable type.
         🪪  parameter.unresolvableType
         💡  IntersectionOf<T> takes an array as T, int given.
 ------ ----------------------------------------------------------------------
```

The reasons:

- the wrong number of type arguments;
- `T` of `IntersectionOf` or `TemplateTypes` is not an array;
- a value of `T` of `TemplateTypes` is not a `Class`;
- `Class` of `TemplateTypes` is not one known class, `'Name'` is not a string literal, or `Class`
  has no template type `Name` (checked where it is written, even when `T` is a template type).

A type holding template types is worked out at each call, and a call that makes it go wrong is
reported there (`function.unresolvableReturnType`), as PHPStan does for its own `value-of<T>`. Give
the template a bound (`@template T of array<string, Future<mixed>>`) and a wrong argument is
reported as a wrong argument instead.

## Notes

- A class of the same name where the type is written wins: with your own `Extract` class in
  scope, `Extract<…>` is that class, not this package's type.
- When `Exclude` leaves nothing, it gives an explicit `never`, which PHPStan reads as "nothing
  left". An implicit `never` would read as a type PHPStan could not work out.
- `IntersectionOf` intersects the values one by one. Taking their union first would lose a
  subtype beside its parent: `Request|HasId` is `HasId`, so `IntersectionOf<array{a: Request, b:
  HasId}>` is `Request`, where intersecting the union would give `HasId`.
- `IntersectionOf` of an empty array is `mixed`: with no values there is nothing to agree with.
- The types are built on PHPStan's late-resolvable types, as PHPStan's guide to custom PHPDoc
  types shows. That interface is outside PHPStan's backward-compatibility promise, so a minor
  PHPStan release may require an update of this package.

## Development

```sh
composer install
vendor/bin/phpunit                 # each assertType() in tests/data, each error in tests/misuse
vendor/bin/phpstan analyse         # level max
vendor/bin/phpcs                   # code style (PSR-12, classes imported with use); vendor/bin/phpcbf fixes it
```

## License

MIT, see `LICENSE`.
