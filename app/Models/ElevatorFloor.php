<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'world',
    'y',
    'min_x',
    'min_z',
    'max_x',
    'max_z',
])]
class ElevatorFloor extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'y' => 'integer',
            'min_x' => 'integer',
            'min_z' => 'integer',
            'max_x' => 'integer',
            'max_z' => 'integer',
        ];
    }
}
