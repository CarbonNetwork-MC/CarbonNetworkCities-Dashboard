<?php

namespace App\Support;

/** Writes a number in the language of the user. */
class Decimals
{
    /** Shows at most two decimals, and none for a whole number. */
    public static function format(float $number): string
    {
        $text = number_format($number, 2, __('dashboard.money.decimal'), __('dashboard.money.thousands'));

        return rtrim(rtrim($text, '0'), __('dashboard.money.decimal'));
    }

    /** Dutch users type a comma. */
    public static function normalize(string $number): string
    {
        return str_replace(',', '.', trim($number));
    }
}
