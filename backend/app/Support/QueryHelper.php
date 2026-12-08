<?php

namespace App\Support;

class QueryHelper
{
    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    public static function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
