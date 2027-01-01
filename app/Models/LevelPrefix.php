<?php

namespace App\Models;

use App\Enums\Profession;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A chat prefix that players receive at a level of a profession. */
#[Fillable(['profession', 'level', 'prefix'])]
class LevelPrefix extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'profession' => Profession::class,
            'level' => 'integer',
        ];
    }
}
