<?php

namespace Database\Seeders;

use App\Enums\LevelGoalType;
use App\Models\LevelGoal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Adds the first goals of the Cities level. Later runs only add types without any goals, so changes by staff stay. */
class LevelGoalSeeder extends Seeder
{
    private const array BLOCKS_MINED = [
        500 => 5,
        1_000 => 10,
        2_500 => 10,
        5_000 => 15,
        10_000 => 15,
        15_000 => 20,
        25_000 => 25,
        50_000 => 30,
        100_000 => 50,
    ];

    private const array BLOCKS_WALKED = [
        1_000 => 5,
        5_000 => 5,
        10_000 => 10,
        25_000 => 10,
        50_000 => 15,
        100_000 => 15,
        250_000 => 20,
        500_000 => 25,
        1_000_000 => 30,
    ];

    private const array JOURNEYS = [
        1 => 10,
        10 => 5,
        25 => 5,
        50 => 10,
        100 => 15,
        250 => 20,
        500 => 25,
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->add(LevelGoalType::MiningLevel, self::miningLevels());
            $this->add(LevelGoalType::BlocksMined, self::BLOCKS_MINED);
            $this->add(LevelGoalType::BlocksWalked, self::BLOCKS_WALKED);
            $this->add(LevelGoalType::Journeys, self::JOURNEYS);
            $this->add(LevelGoalType::RegionDiscovered, [1 => 15]);
            $this->add(LevelGoalType::CityCompleted, [1 => 20]);
            $this->add(LevelGoalType::SecretFound, [1 => 10]);
        });
    }

    /** @param array<int, int> $goals the EXP for each target */
    private function add(LevelGoalType $type, array $goals): void
    {
        if (LevelGoal::query()->where('type', $type)->exists()) {
            return;
        }

        foreach ($goals as $target => $experience) {
            LevelGoal::query()->create(['type' => $type, 'target' => $target, 'experience' => $experience]);
        }
    }

    /** @return array<int, int> */
    private static function miningLevels(): array
    {
        $goals = [];
        foreach (range(2, 25) as $level) {
            $goals[$level] = match (true) {
                $level <= 10 => 10,
                $level <= 20 => 15,
                $level < 25 => 20,
                default => 50,
            };
        }

        return $goals;
    }
}
