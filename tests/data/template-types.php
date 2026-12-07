<?php

declare(strict_types=1);

namespace Pipeline\PHPStan\UtilityTypes\Tests\TemplateTypes;

use function PHPStan\Testing\assertType;

/** @template T */
final class Future {}

final class User {}
final class Orders {}

/**
 * @template TFutures of array<string, Future<mixed>>
 * @param TFutures $futures
 * @return TemplateTypes<TFutures, Future, 'T'>
 */
function await(array $futures): array { throw new \LogicException(); }

/**
 * @param Future<User> $user
 * @param Future<Orders> $orders
 * @param array<string, Future<int>> $many
 */
function t(Future $user, Future $orders, array $many): void
{
    // each value replaced by its template type, the keys kept
    assertType('array{user: Pipeline\PHPStan\UtilityTypes\Tests\TemplateTypes\User, orders: Pipeline\PHPStan\UtilityTypes\Tests\TemplateTypes\Orders}', await(['user' => $user, 'orders' => $orders]));
    // an array of unknown keys: its value type replaced
    assertType('array<string, int>', await($many));
}

/** @param TemplateTypes<array{user: Future<User>, orders?: Future<Orders>}, Future, 'T'> $x optional keys stay optional */
function optional($x): void { assertType('array{user: Pipeline\PHPStan\UtilityTypes\Tests\TemplateTypes\User, orders?: Pipeline\PHPStan\UtilityTypes\Tests\TemplateTypes\Orders}', $x); }
