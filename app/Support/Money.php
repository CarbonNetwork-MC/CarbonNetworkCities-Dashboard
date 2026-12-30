<?php

namespace App\Support;

/** Calculates with whole cents, because a float is not exact. */
class Money
{
    /** An amount of zero or more that fits in a price column. */
    public const PRICE_PATTERN = '/^\d{1,8}(\.\d{1,2})?$/D';

    /** Dutch users type a comma. */
    public static function normalize(string $amount): string
    {
        return str_replace(',', '.', trim($amount));
    }

    /** @param  string  $amount  a decimal with at most two decimals, such as `12.50` */
    public static function toCents(string $amount): int
    {
        [$euros, $cents] = [...explode('.', $amount), ''];

        return (int) $euros * 100 + (int) str_pad($cents, 2, '0');
    }

    public static function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
