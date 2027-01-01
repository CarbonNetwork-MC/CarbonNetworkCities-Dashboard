<?php

namespace App\Models;

use App\Enums\ProgressionUpgrade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * What one upgrade costs and does. Cities defines which upgrades exist.
 *
 * @property ProgressionUpgrade $upgrade
 * @property list<int> $costs
 */
#[Fillable(['upgrade', 'required_level', 'costs', 'effect_per_rank'])]
class ProgressionUpgradeSetting extends Model
{
    protected $table = 'progression_upgrades';

    /** The points that a player spent to reach this rank. A rank above the highest one counts as the highest one. */
    public function spentPoints(int $rank): int
    {
        return (int) array_sum(array_slice($this->costs, 0, $rank));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'upgrade' => ProgressionUpgrade::class,
            'required_level' => 'integer',
            'costs' => 'array',
            'effect_per_rank' => 'float',
        ];
    }
}
