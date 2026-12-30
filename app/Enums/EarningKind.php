<?php

namespace App\Enums;

enum EarningKind: string
{
    /** A percentage of a sale. */
    case Salary = 'salary';

    /** What a customer paid above the total. */
    case Tip = 'tip';
}
