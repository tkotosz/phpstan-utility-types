<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes;

use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Type\CompoundType;
use PHPStan\Type\GeneralizePrecision;
use PHPStan\Type\Generic\TemplateTypeVariance;
use PHPStan\Type\LateResolvableType;
use PHPStan\Type\NeverType;
use PHPStan\Type\Traits\LateResolvableTypeTrait;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use PHPStan\Type\VerbosityLevel;

/**
 * Extract<T, U>: the members of the union T that are U (a subtype of U is kept too; a member only
 * perhaps U, an interface U's classes may also implement, is left out). The counterpart of
 * Exclude<T, U>: together they split T. Resolved once T and U hold no template types any more.
 */
/*
 * @phpstan-ignore phpstanApi.interface (as PHPStan's guide to late-resolvable types shows: may need a change in a
 * minor PHPStan version)
 */
final class ExtractType implements CompoundType, LateResolvableType
{
    use LateResolvableTypeTrait;

    public function __construct(private Type $from, private Type $kept)
    {
    }

    public function getReferencedClasses(): array
    {
        return [...$this->from->getReferencedClasses(), ...$this->kept->getReferencedClasses()];
    }

    public function getReferencedTemplateTypes(TemplateTypeVariance $positionVariance): array
    {
        return [
            ...$this->from->getReferencedTemplateTypes($positionVariance),
            ...$this->kept->getReferencedTemplateTypes($positionVariance),
        ];
    }

    public function equals(Type $type): bool
    {
        return $type instanceof self && $this->from->equals($type->from) && $this->kept->equals($type->kept);
    }

    public function describe(VerbosityLevel $level): string
    {
        return \sprintf('Extract<%s, %s>', $this->from->describe($level), $this->kept->describe($level));
    }

    public function isResolvable(): bool
    {
        return !TypeUtils::containsTemplateType($this->from) && !TypeUtils::containsTemplateType($this->kept);
    }

    protected function getResult(): Type
    {
        if (!$this->isResolvable()) {
            // asked before the call has resolved its template types (a union being simplified):
            // what it may be is all of T; worked out for real once they are known
            return $this->from;
        }
        // late types inside (a template-type<…> of a union, say) resolved first, so the union is seen
        $from = TypeUtils::resolveLateResolvableTypes($this->from);
        $wanted = TypeUtils::resolveLateResolvableTypes($this->kept);
        $kept = [];
        foreach (UnionMembers::of($from) as $member) {
            if ($wanted->isSuperTypeOf($member)->yes()) {
                $kept[] = $member;
            }
        }

        // nothing left: an explicit never (an empty union is an implicit one, which PHPStan takes
        // for a type it could not work out)
        return $kept === [] ? new NeverType(true) : TypeCombinator::union(...$kept);
    }

    /** @param callable(Type): Type $cb */
    public function traverse(callable $cb): Type
    {
        $from = $cb($this->from);
        $kept = $cb($this->kept);

        return $from === $this->from && $kept === $this->kept ? $this : new self($from, $kept);
    }

    public function traverseSimultaneously(Type $right, callable $cb): Type
    {
        if (!$right instanceof self) {
            return $this;
        }
        $from = $cb($this->from, $right->from);
        $kept = $cb($this->kept, $right->kept);

        return $from === $this->from && $kept === $this->kept ? $this : new self($from, $kept);
    }

    public function generalize(GeneralizePrecision $precision): Type
    {
        return $this;
    }

    public function toPhpDocNode(): TypeNode
    {
        return new GenericTypeNode(
            new IdentifierTypeNode('Extract'),
            [$this->from->toPhpDocNode(), $this->kept->toPhpDocNode()],
        );
    }
}
