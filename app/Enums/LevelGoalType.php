<?php

namespace App\Enums;

/** What a player does to reach a goal of the Cities level. Cities uses the same values. */
enum LevelGoalType: string
{
    case MiningLevel = 'mining_level';
    case BlocksMined = 'blocks_mined';
    case BlocksWalked = 'blocks_walked';
    case Journeys = 'journeys';
    case PinPayments = 'pin_payments';
    case ItemsRecycled = 'items_recycled';
    case HoursPlayed = 'hours_played';
    case DaysPlayed = 'days_played';
    // These are about doing something for the first time. They have one goal, with 1 as the target.
    case FirstHouse = 'first_house';
    case FirstCompany = 'first_company';
    case FirstJob = 'first_job';
    case FirstAtmUse = 'first_atm_use';
    case DashboardLinked = 'dashboard_linked';
    case FirstSale = 'first_sale';
    // These give their EXP for every region, city or sign. They have one goal, with 1 as the target.
    case RegionDiscovered = 'region_discovered';
    case CityCompleted = 'city_completed';
    case SecretFound = 'secret_found';
}
