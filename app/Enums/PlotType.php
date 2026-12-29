<?php

namespace App\Enums;

enum PlotType: string
{
    case House = 'house';
    case Store = 'store';
    case Farm = 'farm';
    case Factory = 'factory';
    case Office = 'office';
    case Other = 'other';
}
