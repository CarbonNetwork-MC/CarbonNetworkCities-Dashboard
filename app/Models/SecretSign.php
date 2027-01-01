<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A hidden sign that gives every player who finds it EXP for the Cities level once. */
#[Fillable(['world', 'x', 'y', 'z'])]
class SecretSign extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'x' => 'integer',
            'y' => 'integer',
            'z' => 'integer',
        ];
    }
}
