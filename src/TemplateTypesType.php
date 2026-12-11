<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes;

use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprStringNode;
use PHPStan\PhpDocParser\Ast\Type\ConstTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Type\ArrayType;
use PHPStan\Type\CompoundType;
use PHPStan\Type\Constant\ConstantArrayTypeBuilder;
use PHPStan\Type\ErrorType;
use PHPStan\Type\GeneralizePrecision;
use PHPStan\Type\Generic\TemplateTypeVariance;
use PHPStan\Type\LateResolvableType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Traits\LateResolvableTypeTrait;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use PHPStan\Type\VerbosityLevel;

/**
 * TemplateTypes<T, Class, 'Name'>: the array T with each value replaced by its template type
 * Name of Class, the keys kept: `array{user: Future<User>}` → `array{user: User}`.
 * What `template-type<…>` does for one type, for every value of an array.
 */
/*
 * @phpstan-ignore phpstanApi.interface (as PHPStan's guide to late-resolvable types shows: may need a change in a
 * minor PHPStan version)
 */
final class TemplateTypesType implements CompoundType, LateResolvableType
{
    use LateResolvableTypeTrait;

    /** @param class-string $class */
    public function __construct(private Type $array, private string $class, private string $name)
    {
    }

    public function getReferencedClasses(): array
    {
        return [...$this->array->getReferencedClasses(), $this->class];
    }

    public function getReferencedTemplateTypes(TemplateTypeVariance $positionVariance): array
    {
        return $this->array->getReferencedTemplateTypes($positionVariance);
    }

    public function equals(Type $type): bool
    {
        return $type instanceof self
            && $this->array->equals($type->array)
            && $this->class === $type->class
            && $this->name === $type->name;
    }

    public function describe(VerbosityLevel $level): string
    {
        return \sprintf("TemplateTypes<%s, %s, '%s'>", $this->array->describe($level), $this->class, $this->name);
    }

    public function isResolvable(): bool
    {
        return !TypeUtils::containsTemplateType($this->array);
    }

    protected function getResult(): Type
    {
        $array = TypeUtils::resolveLateResolvableTypes($this->array);
        if (!$array->isArray()->yes()) {
            return new ErrorType(\sprintf(
                '%s takes an array as T, %s given.',
                $this->operator(),
                $array->describe(VerbosityLevel::typeOnly()),
            ));
        }
        $shapes = $array->getConstantArrays();
        if ($shapes === []) {
            // an array of unknown keys: its one value type replaced
            $value = $this->templateTypeOf($array->getIterableValueType());

            return $value instanceof ErrorType ? $value : new ArrayType($array->getIterableKeyType(), $value);
        }
        $results = [];
        foreach ($shapes as $shape) {
            $builder = ConstantArrayTypeBuilder::createEmpty();
            foreach ($shape->getKeyTypes() as $i => $key) {
                $value = $this->templateTypeOf($shape->getValueTypes()[$i]);
                if ($value instanceof ErrorType) {
                    return $value;
                }
                $builder->setOffsetValueType($key, $value, $shape->isOptionalKey($i));
            }
            $results[] = $builder->getArray();
        }

        return TypeCombinator::union(...$results);
    }

    /** The template type of one value; an error type with the reason when the value is not of the class. */
    private function templateTypeOf(Type $value): Type
    {
        if (!(new ObjectType($this->class))->isSuperTypeOf($value)->yes()) {
            return new ErrorType(\sprintf(
                '%s: every value of T must be a %s, %s given.',
                $this->operator(),
                $this->class,
                $value->describe(VerbosityLevel::typeOnly()),
            ));
        }

        return $value->getTemplateType($this->class, $this->name);
    }

    private function operator(): string
    {
        return \sprintf("TemplateTypes<T, %s, '%s'>", $this->class, $this->name);
    }

    /** @param callable(Type): Type $cb */
    public function traverse(callable $cb): Type
    {
        $array = $cb($this->array);

        return $array === $this->array ? $this : new self($array, $this->class, $this->name);
    }

    public function traverseSimultaneously(Type $right, callable $cb): Type
    {
        if (!$right instanceof self) {
            return $this;
        }
        $array = $cb($this->array, $right->array);

        return $array === $this->array ? $this : new self($array, $this->class, $this->name);
    }

    public function generalize(GeneralizePrecision $precision): Type
    {
        return $this;
    }

    public function toPhpDocNode(): TypeNode
    {
        return new GenericTypeNode(new IdentifierTypeNode('TemplateTypes'), [
            $this->array->toPhpDocNode(),
            new IdentifierTypeNode($this->class),
            new ConstTypeNode(new ConstExprStringNode($this->name, ConstExprStringNode::SINGLE_QUOTED)),
        ]);
    }
}
