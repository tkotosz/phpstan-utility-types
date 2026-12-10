<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes;

use PHPStan\Type\Type;
use PHPStan\Type\TypeUtils;

/**
 * The members of a union, as Exclude<T, U> and Extract<T, U> take it apart: `bool` as `true` and
 * `false`, an enum as its cases. PHPStan keeps each of those as one type, so a member taken whole
 * would never be only `true` or only one case.
 */
final class UnionMembers
{
    /** @return list<Type> */
    public static function of(Type $union): array
    {
        $members = [];
        foreach (TypeUtils::flattenTypes($union) as $member) {
            $values = $member->isBoolean()->yes() || $member->isEnum()->yes() ? $member->getFiniteTypes() : [];
            array_push($members, ...($values === [] ? [$member] : $values));
        }

        return $members;
    }
}
