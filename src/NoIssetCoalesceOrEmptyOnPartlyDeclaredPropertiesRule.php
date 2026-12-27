<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoIssetCoalesceOrEmptyOnPartlyDeclaredProperties;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Empty_;
use PhpParser\Node\Expr\Isset_;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Node\Printer\ExprPrinter;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\UnionType;

/**
 * Reports ??, isset() and empty() on a property that some of the types its object may have
 * don't declare. PHP takes a property the object lacks as a missing value there, so the construct
 * hides which type the object is. PHPStan reports a property that none of the types has, and any
 * ??= on one that some lack, and says nothing of the rest.
 *
 * @implements Rule<Expr>
 */
final readonly class NoIssetCoalesceOrEmptyOnPartlyDeclaredPropertiesRule implements Rule
{
    public function __construct(private ExprPrinter $exprPrinter)
    {
    }

    #[Override]
    public function getNodeType(): string
    {
        return Expr::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        [$construct, $operands] = match (true) {
            $node instanceof Coalesce => ['`??`', [$node->left]],
            $node instanceof Isset_ => ['`isset()`', $node->vars],
            $node instanceof Empty_ => ['`empty()`', [$node->expr]],
            default => ['', []],
        };

        $errors = [];

        foreach ($operands as $operand) {
            foreach (self::propertyReads($operand) as $read) {
                $error = $this->errorOn($read, $construct, $scope);

                if ($error !== null) {
                    $errors[] = $error;
                }
            }
        }

        return $errors;
    }

    /**
     * Each property read in the operand that PHP lets be missing: the operand itself, and what it
     * reads through, up to the first expression of another kind, such as a call
     *
     * @return list<PropertyFetch|NullsafePropertyFetch>
     */
    private static function propertyReads(Expr $operand): array
    {
        $reads = [];

        while (
            $operand instanceof PropertyFetch
            || $operand instanceof NullsafePropertyFetch
            || $operand instanceof ArrayDimFetch
        ) {
            if (!$operand instanceof ArrayDimFetch) {
                $reads[] = $operand;
            }

            $operand = $operand->var;
        }

        return $reads;
    }

    private function errorOn(PropertyFetch|NullsafePropertyFetch $read, string $construct, Scope $scope): ?IdentifierRuleError
    {
        if (!$read->name instanceof Identifier) {
            return null;
        }

        $property = $read->name->toString();
        $type = TypeCombinator::removeNull($scope->getType($read->var));

        // PHPStan itself reports a property that no type has
        if (!$type->hasInstanceProperty($property)->maybe()) {
            return null;
        }

        $declaring = [];
        $lacking = [];

        foreach ($type instanceof UnionType ? $type->getTypes() : [$type] as $member) {
            if ($member->hasInstanceProperty($property)->yes()) {
                $declaring = [...$declaring, ...self::classNames($member)];
            } elseif (!self::mayHoldUndeclaredProperties($member)) {
                $lacking = [...$lacking, ...self::classNames($member)];
            }
        }

        if ($lacking === []) {
            return null;
        }

        return RuleErrorBuilder::message(sprintf(
            '`%s` is read under %s, but `%s` %s no `$%s`, so a value of that type passes for a missing one without being handled.',
            $this->exprPrinter->printExpr($read),
            $construct,
            implode('` and `', $lacking),
            count($lacking) === 1 ? 'declares' : 'declare',
            $property,
        ))
            ->identifier('property.undeclaredHidden')
            ->line($read->getStartLine())
            ->tip($this->tip($read->var, $property, $declaring))
            ->build();
    }

    /**
     * @param list<string> $declaring The classes that declare the property
     */
    private function tip(Expr $object, string $property, array $declaring): string
    {
        $printed = $this->exprPrinter->printExpr($object);

        if (count($declaring) !== 1) {
            return sprintf(
                'Test which type `%s` is with `instanceof` first, and read `$%s` only on one that declares it.',
                $printed,
                $property,
            );
        }

        return sprintf(
            $object instanceof CallLike
                ? 'Assign `%s` to a variable, test that with `instanceof \%s`, read `$%s` only where it holds, and say what happens where it does not.'
                : 'Test `%s instanceof \%s` first, read `$%s` only where it holds, and say what happens where it does not.',
            $printed,
            $declaring[0],
            $property,
        );
    }

    /**
     * Whether an object of the type may have a property no declaration lists: one whose class PHPStan
     * doesn't know, or whose class allows dynamic properties or answers for them in __get()
     */
    private static function mayHoldUndeclaredProperties(Type $type): bool
    {
        $classes = $type->getObjectClassReflections();

        return $classes === [] || array_filter(
            $classes,
            static fn (ClassReflection $class): bool => $class->allowsDynamicProperties(),
        ) !== [];
    }

    /**
     * @return list<string>
     */
    private static function classNames(Type $type): array
    {
        return array_map(
            static fn (ClassReflection $class): string => $class->getDisplayName(),
            $type->getObjectClassReflections(),
        );
    }
}
