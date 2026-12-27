<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoIssetCoalesceOrEmptyOnPartlyDeclaredProperties\Tests\data;

final class Reported
{
    public function constructs(Success|Failure $result): void
    {
        $a = $result->value ?? 'none';
        $b = isset($result->value);
        $c = empty($result->value);
        $d = isset($result->error);
    }

    public function objects(Order $order, Success|Failure|null $maybe, Result $result, Success|Failure|Pending $three): void
    {
        $a = Maker::make()->value ?? 'none';
        $b = $order->result->value ?? 'none';
        $c = $maybe->value ?? 'none';
        $d = $maybe?->value ?? 'none';
        $e = $result->value ?? 'none';
        $f = $three->value ?? 'none';
    }

    public function insideALongerRead(Success|Failure $result): void
    {
        $a = $result->address->city ?? 'none';
        $b = $result->labels['en'] ?? 'none';
        $c = isset($result->labels['en']);
    }

    public function chained(Success|Failure $result): void
    {
        $a = $result->value ?? $result->error ?? 'none';
    }

    public function parentTypes(Open $open, Result&Tagged $both): void
    {
        $a = $open->extra ?? 'none';
        $b = $both->value ?? 'none';
    }
}
