<?php

namespace App\Enums;

/** What a player does to reach a goal of the Cities level. Cities uses the same values. */
enum LevelGoalType: string
{
    case MiningLevel = 'mining_level';
    case BlocksMined = 'blocks_mined';
    case BlocksWalked = 'blocks_walked';
    case Journeys = 'journeys';
    // These give their EXP for every region, city or sign. They have one goal, with 1 as the target.
    case RegionDiscovered = 'region_discovered';
    case CityCompleted = 'city_completed';
    case SecretFound = 'secret_found';
}
