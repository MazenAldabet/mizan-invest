<?php

namespace App\Domain\Recommendations;

use InvalidArgumentException;

class SharePriceLimit
{
    /** @return numeric-string */
    public static function configured(): string
    {
        return self::decimal((string) config('research.max_share_price_usd'));
    }

    public static function allows(string $price, ?string $limit = null): bool
    {
        return bccomp(self::decimal($price), self::decimal($limit ?? self::configured()), 8) < 0;
    }

    /** @return numeric-string */
    private static function decimal(string $value): string
    {
        if (! is_numeric($value) || ! preg_match('/^\d{1,20}(?:\.\d{1,8})?$/D', $value) || bccomp($value, '0', 8) <= 0) {
            throw new InvalidArgumentException('A positive USD price with at most eight decimal places is required.');
        }

        return $value;
    }
}
