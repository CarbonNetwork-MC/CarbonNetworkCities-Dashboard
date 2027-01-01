<?php

namespace App\Enums;

/** What a player does to reach a goal of the Cities level. Cities uses the same values. */
enum LevelGoalType: string
{
    case MiningLevel = 'mining_level';
    case BlocksMined = 'blocks_mined';
}
