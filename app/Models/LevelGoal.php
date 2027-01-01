<?php

namespace App\Models;

use App\Enums\LevelGoalType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A goal that gives every player EXP for the Cities level once. */
#[Fillable(['type', 'target', 'experience'])]
class LevelGoal extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => LevelGoalType::class,
            'target' => 'integer',
            'experience' => 'integer',
        ];
    }
}
