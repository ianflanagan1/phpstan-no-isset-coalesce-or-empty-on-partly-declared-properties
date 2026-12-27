<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoIssetCoalesceOrEmptyOnPartlyDeclaredProperties\Tests\data;

use stdClass;

final class Allowed
{
    public function declaredByEveryType(Success $success, ?Success $maybe, Order $order): void
    {
        $a = $success->value ?? 'none';
        $b = $maybe->value ?? 'none';
        $c = $order->last->value ?? 'none';
        $d = isset($success->address->city);
        $e = empty($success->labels['en']);
        $success->value ??= 'none';
    }

    public function testedFirst(Success|Failure $result): void
    {
        $a = $result instanceof Success ? $result->value ?? 'none' : 'failed';
        $b = $result instanceof Success && isset($result->value);

        if (!$result instanceof Success) {
            return;
        }

        $c = $result->value ?? 'none';
    }

    /**
     * @param array{value?: string} $array
     */
    public function notAProperty(array $array, Success|Failure|null $result): void
    {
        $a = $array['value'] ?? 'none';
        $b = isset($result);
        $c = $result ?? 'none';
    }

    /**
     * @param object{value?: string} $shape
     */
    public function objectsWhosePropertiesNoDeclarationLists(
        stdClass $decoded,
        object $any,
        Bag $bag,
        Magic $magic,
        object $shape,
    ): void {
        $a = $decoded->value ?? 'none';
        $b = $any->value ?? 'none';
        $c = $bag->value ?? 'none';
        $d = $magic->value ?? 'none';
        $e = $shape->value ?? 'none';
    }

    public function reportedByPhpstanItself(Success|Failure $result): void
    {
        $a = $result->typo ?? 'none';
        $result->value ??= 'none';
    }
}
