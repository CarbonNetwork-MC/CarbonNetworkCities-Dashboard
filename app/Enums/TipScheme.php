<?php

namespace App\Enums;

enum TipScheme: string
{
    case Seller = 'seller';

    /** Everyone who works there gets the same. The owner gets nothing. */
    case Shared = 'shared';
}
