<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A public area in which players can mine ore. */
#[Fillable([
    'name',
    'world',
    'min_x',
    'min_y',
    'min_z',
    'max_x',
    'max_y',
    'max_z',
    'blocks',
])]
class Mine extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'min_x' => 'integer',
            'min_y' => 'integer',
            'min_z' => 'integer',
            'max_x' => 'integer',
            'max_y' => 'integer',
            'max_z' => 'integer',
        ];
    }
}
