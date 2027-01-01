<?php

namespace App\Models;

use App\Support\Materials;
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

    /**
     * Returns the share of every block, like MineBlocks in Cities reads it. `80%stone,20%coal_ore` gives
     * `['STONE' => '80', 'COAL_ORE' => '20']`.
     *
     * @return array<string, string>
     */
    public function shares(): array
    {
        $shares = [];
        foreach (explode(',', $this->blocks) as $part) {
            [$share, $block] = str_contains($part, '%') ? explode('%', $part, 2) : ['1', $part];
            $shares[Materials::normalize(str_replace('minecraft:', '', $block))] = trim($share);
        }

        return $shares;
    }

    /** @param  array<string, string>  $shares  as {@see shares()} returns them */
    public static function pattern(array $shares): string
    {
        $parts = [];
        foreach ($shares as $block => $share) {
            $share = str_contains($share, '.') ? rtrim(rtrim($share, '0'), '.') : $share;
            $parts[] = "{$share}%".mb_strtolower($block);
        }

        return implode(',', $parts);
    }
}
