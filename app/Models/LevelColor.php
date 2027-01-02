<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The color that the number of a Cities level has from this level on. */
#[Fillable(['level', 'color_id'])]
class LevelColor extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['level' => 'integer'];
    }

    /** @return BelongsTo<ChatColor, $this> */
    public function color(): BelongsTo
    {
        return $this->belongsTo(ChatColor::class, 'color_id');
    }
}
