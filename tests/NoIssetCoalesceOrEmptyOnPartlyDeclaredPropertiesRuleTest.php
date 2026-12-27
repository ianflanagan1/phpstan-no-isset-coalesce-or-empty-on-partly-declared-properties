<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoIssetCoalesceOrEmptyOnPartlyDeclaredProperties\Tests;

use IanFlanagan\PhpstanRules\NoIssetCoalesceOrEmptyOnPartlyDeclaredProperties\NoIssetCoalesceOrEmptyOnPartlyDeclaredPropertiesRule;
use Override;
use PHPStan\Node\Printer\ExprPrinter;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoIssetCoalesceOrEmptyOnPartlyDeclaredPropertiesRule>
 */
final class NoIssetCoalesceOrEmptyOnPartlyDeclaredPropertiesRuleTest extends RuleTestCase
{
    private const string DATA = 'IanFlanagan\PhpstanRules\NoIssetCoalesceOrEmptyOnPartlyDeclaredProperties\Tests\data\\';

    public function test_each_construct_on_a_property_only_some_types_declare_is_reported(): void
    {
        $this->analyse([__DIR__ . '/data/reported.php'], [
            self::error(11, '$result', 'value', '`??`', ['Failure'], 'Success'),
            self::error(12, '$result', 'value', '`isset()`', ['Failure'], 'Success'),
            self::error(13, '$result', 'value', '`empty()`', ['Failure'], 'Success'),
            self::error(14, '$result', 'error', '`isset()`', ['Success'], 'Failure'),
            self::error(19, '\\' . self::DATA . 'Maker::make()', 'value', '`??`', ['Failure'], 'Success'),
            self::error(20, '$order->result', 'value', '`??`', ['Failure'], 'Success'),
            self::error(21, '$maybe', 'value', '`??`', ['Failure'], 'Success'),
            self::error(22, '$maybe', 'value', '`??`', ['Failure'], 'Success', '?->'),
            self::error(23, '$result', 'value', '`??`', ['Result'], null),
            self::error(24, '$three', 'value', '`??`', ['Failure', 'Pending'], 'Success'),
            self::error(29, '$result', 'address', '`??`', ['Failure'], 'Success'),
            self::error(30, '$result', 'labels', '`??`', ['Failure'], 'Success'),
            self::error(31, '$result', 'labels', '`isset()`', ['Failure'], 'Success'),
            self::error(36, '$result', 'value', '`??`', ['Failure'], 'Success'),
            self::error(36, '$result', 'error', '`??`', ['Success'], 'Failure'),
            self::error(41, '$open', 'extra', '`??`', ['Open'], null),
            self::error(42, '$both', 'value', '`??`', ['Result', 'Tagged'], null),
        ]);
    }

    public function test_a_property_every_type_declares_or_whose_type_was_tested_first_is_allowed(): void
    {
        $this->analyse([__DIR__ . '/data/allowed.php'], []);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new NoIssetCoalesceOrEmptyOnPartlyDeclaredPropertiesRule(
            self::getContainer()->getByType(ExprPrinter::class),
        );
    }

    /**
     * @param non-empty-list<string> $lacking
     * @return array{string, int, string}
     */
    private static function error(int $line, string $object, string $property, string $construct, array $lacking, ?string $declaring, string $operator = '->'): array
    {
        $names = implode('` and `', array_map(static fn (string $class): string => self::DATA . $class, $lacking));

        return [
            sprintf(
                '`%s%s%s` is read under %s, but `%s` %s no `$%s`, so a value of that type passes for a missing one without being handled.',
                $object,
                $operator,
                $property,
                $construct,
                $names,
                count($lacking) === 1 ? 'declares' : 'declare',
                $property,
            ),
            $line,
            $declaring === null
                ? sprintf('Test which type `%s` is with `instanceof` first, and read `$%s` only on one that declares it.', $object, $property)
                : sprintf(str_ends_with($object, ')')
                    ? 'Assign `%s` to a variable, test that with `instanceof \%s`, read `$%s` only where it holds, and say what happens where it does not.'
                    : 'Test `%s instanceof \%s` first, read `$%s` only where it holds, and say what happens where it does not.', $object, self::DATA . $declaring, $property),
        ];
    }
}
