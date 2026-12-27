<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoIssetCoalesceOrEmptyOnPartlyDeclaredProperties\Tests\data;

use AllowDynamicProperties;

interface Result
{
}

final class Success implements Result
{
    public ?string $value = null;

    public ?Address $address = null;

    /** @var array<string, string> */
    public array $labels = [];
}

final class Failure implements Result
{
    public string $error = '';
}

final class Pending
{
}

final class Address
{
    public ?string $city = null;
}

final class Order
{
    public Success|Failure $result;

    public ?Success $last = null;
}

interface Tagged
{
}

class Open
{
}

final class Extended extends Open
{
    public ?string $extra = null;
}

#[AllowDynamicProperties]
final class Bag
{
}

final class Magic
{
    public function __get(string $name): string
    {
        return $name;
    }

    public function __isset(string $name): bool
    {
        return true;
    }
}

final class Maker
{
    public static function make(): Success|Failure
    {
        return new Failure();
    }
}
