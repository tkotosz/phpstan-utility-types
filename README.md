# PHPStan utility types

Utility types for PHPStan's PHPDoc, as TypeScript has them: types computed from other types,
generics included. PHPStan's own `key-of<T>`, `value-of<T>` and `template-type<T, Class, 'Name'>`
work on one type; these fill the gaps they leave.

| Type | Gives | Example |
| --- | --- | --- |
| `Exclude<T, U>` | the members of the union `T` that are not `U` (a subtype of `U` is removed; a member only partly `U` stays) | `Exclude<InvalidEmail\|Taken\|Broken, InvalidEmail>` is `Taken\|Broken` |
| `TemplateTypes<T, Class, 'Name'>` | the array `T` with each value replaced by its template type `Name` of `Class`, the keys kept | `TemplateTypes<array{user: Future<User>, orders: Future<Orders>}, Future, 'T'>` is `array{user: User, orders: Orders}` |
| `IntersectionOf<T>` | the values of the array `T`, all at once: what `value-of<T>` gives as a union, as an intersection | `IntersectionOf<array{a: Request, b: HasId}>` is `Request` |

All three work with generics: they are worked out once the templates are known, at each call.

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

/**
 * Waits for every future: their values by the same keys.
 *
 * @template TFutures of array<string, Future<mixed>>
 * @param TFutures $futures
 * @return TemplateTypes<TFutures, Future, 'T'>
 */
function await(array $futures): array { … }
```

## Installation

```sh
composer require --dev pipeline/phpstan-utility-types
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) it is picked up
by itself; otherwise include it in your PHPStan configuration:

```yaml
includes:
    - vendor/pipeline/phpstan-utility-types/extension.neon
```

Requires PHP 8.4 or later and PHPStan 2.4 or later.

## Notes

- When `Exclude` leaves nothing, it gives an explicit `never`.
- `IntersectionOf` takes the values one by one: a union of them first would lose a subtype
  standing beside its parent (`Request|HasId` is `HasId`).
- The types implement PHPStan's late-resolvable types as its guide to custom PHPDoc types shows;
  that interface is outside PHPStan's backward-compatibility promise, so a minor PHPStan release
  may need an update of this package.

## Development

```sh
composer install
vendor/bin/phpunit                 # each assertType() in tests/data, by PHPStan's own TypeInferenceTestCase
vendor/bin/phpstan analyse         # level max
```

## License

MIT, see `LICENSE`.
