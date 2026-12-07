# PHPStan utility types

A PHPStan extension with three PHPDoc types that compute a type from other types, in the spirit
of TypeScript's utility types:

| Type                              | Gives                                                                      |
| --------------------------------- | -------------------------------------------------------------------------- |
| `Exclude<T, U>`                   | the union `T` without its members that are `U`                             |
| `TemplateTypes<T, Class, 'Name'>` | the array `T` with each value replaced by its template type `Name` of `Class` |
| `IntersectionOf<T>`               | the intersection of the values of the array `T`                            |

All three work with generics: each is worked out at the call, once the template types are known.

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
composer require --dev pipeline/phpstan-utility-types
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) it is picked up
automatically. Otherwise include it in your PHPStan configuration:

```yaml
includes:
    - vendor/pipeline/phpstan-utility-types/extension.neon
```

Requires PHP 8.4 or later and PHPStan 2.4 or later.

## Notes

- When `Exclude` leaves nothing, it gives an explicit `never`, which PHPStan reads as "nothing
  left". An implicit `never` would read as a type PHPStan could not work out.
- `IntersectionOf` intersects the values one by one. Taking their union first would lose a
  subtype beside its parent: `Request|HasId` is `HasId`, so `IntersectionOf<array{a: Request, b:
  HasId}>` is `Request`, where intersecting the union would give `HasId`.
- The types are built on PHPStan's late-resolvable types, as PHPStan's guide to custom PHPDoc
  types shows. That interface is outside PHPStan's backward-compatibility promise, so a minor
  PHPStan release may require an update of this package.

## Development

```sh
composer install
vendor/bin/phpunit                 # each assertType() in tests/data (TypeInferenceTestCase)
vendor/bin/phpstan analyse         # level max
```

## License

MIT, see `LICENSE`.
