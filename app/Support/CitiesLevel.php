<?php

namespace App\Support;

use App\Models\Player;

/** The Cities level of a player with the EXP towards the next one, calculated like `PlayerLevel` in Cities. */
final readonly class CitiesLevel
{
    private const int EXPERIENCE_PER_LEVEL = 100;

    /**
     * @param  int  $gained  the EXP since the level started
     * @param  int  $cost  the EXP between the level and the next one
     */
    private function __construct(
        public int $level,
        public int $gained,
        public int $cost = self::EXPERIENCE_PER_LEVEL,
        // There is no fixed highest level, because new goals can be added.
        public bool $maximum = false,
    ) {}

    public static function of(Player $player): self
    {
        $experience = (int) $player->levelGoals()->sum('experience');

        return new self(intdiv($experience, self::EXPERIENCE_PER_LEVEL), $experience % self::EXPERIENCE_PER_LEVEL);
    }

    /** From 0 to 100. */
    public function percentage(): float
    {
        return $this->gained * 100 / $this->cost;
    }
}
