<?php

namespace App\Enums;

/** What companies of a type do. */
enum CompanyFunction: string
{
    case Regular = 'regular';
    case Wholesale = 'wholesale';
    case Municipality = 'municipality';
    case Bank = 'bank';
    case ChamberOfCommerce = 'coc';
    case Holding = 'holding';

    /** Whether players can apply for it. Only staff register the others. */
    public function isForPlayers(): bool
    {
        return $this === self::Regular || $this === self::Holding;
    }

    /** Whether a country has at most one open company with this function. Cities has the same rule. */
    public function isUniquePerCountry(): bool
    {
        return $this === self::Municipality || $this === self::ChamberOfCommerce;
    }
}
