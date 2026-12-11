<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\UtilityTypes;

use PHPStan\Analyser\NameScope;
use PHPStan\PhpDoc\TypeNodeResolver;
use PHPStan\PhpDoc\TypeNodeResolverAwareExtension;
use PHPStan\PhpDoc\TypeNodeResolverExtension;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ErrorType;
use PHPStan\Type\LateResolvableType;
use PHPStan\Type\Type;
use PHPStan\Type\VerbosityLevel;

/**
 * `Exclude<T, U>`, `Extract<T, U>`, `TemplateTypes<T, Class, 'Name'>` and `IntersectionOf<T>` in PHPDoc.
 *
 * As PHPStan does for its own `key-of<T>`: a type holding no template types is worked out here,
 * and a misused one is an error type with the reason, which PHPStan reports where it is written
 * ("contains unresolvable type"). A type holding template types is worked out at each call, and
 * reported there if it goes wrong.
 *
 * A class of the same name where the type is written wins: a project's own `Extract<…>` keeps its
 * meaning.
 */
final class UtilityTypesTypeNodeResolverExtension implements TypeNodeResolverExtension, TypeNodeResolverAwareExtension
{
    private const array NAMES = ['Exclude', 'Extract', 'IntersectionOf', 'TemplateTypes'];

    private TypeNodeResolver $resolver;

    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    public function setTypeNodeResolver(TypeNodeResolver $typeNodeResolver): void
    {
        $this->resolver = $typeNodeResolver;
    }

    public function resolve(TypeNode $typeNode, NameScope $nameScope): ?Type
    {
        if (!$typeNode instanceof GenericTypeNode) {
            return null;
        }
        $name = (string) $typeNode->type;
        if (
            !\in_array($name, self::NAMES, true)
            || $this->reflectionProvider->hasClass($nameScope->resolveStringName($name))
        ) {
            return null;
        }
        $arguments = array_map(
            fn (TypeNode $argument): Type => $this->resolver->resolve($argument, $nameScope),
            $typeNode->genericTypes,
        );

        return match ($name) {
            'Exclude' => \count($arguments) === 2
                ? self::resolvedIfPossible(new ExcludeType($arguments[0], $arguments[1]))
                : self::wrongCount('Exclude<T, U>', 2, \count($arguments)),
            'Extract' => \count($arguments) === 2
                ? self::resolvedIfPossible(new ExtractType($arguments[0], $arguments[1]))
                : self::wrongCount('Extract<T, U>', 2, \count($arguments)),
            'IntersectionOf' => \count($arguments) === 1
                ? self::resolvedIfPossible(new IntersectionOfType($arguments[0]))
                : self::wrongCount('IntersectionOf<T>', 1, \count($arguments)),
            'TemplateTypes' => \count($arguments) === 3
                ? self::templateTypes($arguments[0], $arguments[1], $arguments[2])
                : self::wrongCount("TemplateTypes<T, Class, 'Name'>", 3, \count($arguments)),
        };
    }

    private static function templateTypes(Type $array, Type $class, Type $name): Type
    {
        $operator = "TemplateTypes<T, Class, 'Name'>";
        $classNames = $class->getObjectClassNames();
        if (\count($classNames) !== 1) {
            return new ErrorType(\sprintf(
                '%s takes one class as Class, %s given.',
                $operator,
                $class->describe(VerbosityLevel::typeOnly()),
            ));
        }
        $classes = $class->getObjectClassReflections();
        if ($classes === []) {
            return new ErrorType(\sprintf('%s: class %s not found.', $operator, $classNames[0]));
        }
        $names = $name->getConstantStrings();
        if (\count($names) !== 1) {
            return new ErrorType(\sprintf(
                "%s takes the template's name as a string literal as 'Name', %s given.",
                $operator,
                $name->describe(VerbosityLevel::precise()),
            ));
        }
        if (!$classes[0]->getTemplateTypeMap()->hasType($names[0]->getValue())) {
            return new ErrorType(\sprintf(
                '%s: %s has no template type %s.',
                $operator,
                $classes[0]->getName(),
                $names[0]->getValue(),
            ));
        }

        return self::resolvedIfPossible(new TemplateTypesType($array, $classes[0]->getName(), $names[0]->getValue()));
    }

    private static function resolvedIfPossible(LateResolvableType&Type $type): Type
    {
        return $type->isResolvable() ? $type->resolve() : $type;
    }

    private static function wrongCount(string $operator, int $expected, int $given): ErrorType
    {
        return new ErrorType(\sprintf(
            '%s takes %d type argument%s, %d given.',
            $operator,
            $expected,
            $expected === 1 ? '' : 's',
            $given,
        ));
    }
}
