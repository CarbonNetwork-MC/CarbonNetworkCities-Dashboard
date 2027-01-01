<?php

use App\Support\CitiesLevel;

it('calculates the level like Cities', function (array $experience, int $level, int $gained) {
    $player = shopPlayer('Explorer');
    foreach ($experience as $goal => $amount) {
        $player->levelGoals()->create(['goal' => "blocks_mined:{$goal}", 'experience' => $amount]);
    }

    $progress = CitiesLevel::of($player);
    expect([$progress->level, $progress->gained, $progress->percentage()])->toBe([$level, $gained, (float) $gained]);
})->with([
    'nothing' => [[], 0, 0],
    'just before a level' => [[90, 9], 0, 99],
    'exactly a level' => [[90, 10], 1, 0],
    'more levels at once' => [[250, 7], 2, 57],
]);

it('shows the level of the player above the progression', function () {
    $player = shopPlayer('Explorer');
    $player->levelGoals()->create(['goal' => 'region_discovered:centre', 'experience' => 115]);
    $player->levelGoals()->create(['goal' => 'staff:1', 'experience' => 20]);
    shopPlayer('Someone')->levelGoals()->create(['goal' => 'region_discovered:centre', 'experience' => 60]);

    $this->actingAs($player->accountLink->user)->get('/dashboard')->assertOk()
        ->assertSeeInOrder(['Cities · Level 1', '35/100 EXP', '35% to level 2', __('dashboard.progression.title').'</a>'], false);
});
