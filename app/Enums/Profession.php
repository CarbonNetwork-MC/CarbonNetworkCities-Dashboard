<?php

namespace App\Enums;

/** The values must match the Profession enum of the Cities plugin. */
enum Profession: string
{
    case Mining = 'mining';
    case Farming = 'farming';
    case Fishing = 'fishing';
    case Woodcutting = 'woodcutting';
}
