<?php

namespace App\Enums;

enum TransportType: string
{
    case Bus = 'bus';
    case Train = 'train';
    case Metro = 'metro';
    case Tram = 'tram';
    case Plane = 'plane';
    case Boat = 'boat';
}
