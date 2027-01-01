<?php

namespace App\Enums;

/** What companies of a type do. Everything except a regular company is only registered by staff. */
enum CompanyFunction: string
{
    case Regular = 'regular';
    case Wholesale = 'wholesale';
    case Municipality = 'municipality';
    case Bank = 'bank';
    case ChamberOfCommerce = 'coc';

    /** Whether a country has at most one open company with this function. Cities has the same rule. */
    public function isUniquePerCountry(): bool
    {
        return $this === self::Municipality || $this === self::ChamberOfCommerce;
    }
}
