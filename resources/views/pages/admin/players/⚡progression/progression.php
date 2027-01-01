<?php

use App\Actions\Progression\ChangePlayerProgression;
use App\Enums\DashboardPermission;
use App\Enums\Profession;
use App\Models\Player;
use App\Models\ProgressionSetting;
use App\Support\ProfessionProgress;
use App\Support\ResourceIncome;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** The progression of a player on the page of that player. */
new class extends Component
{
    #[Locked]
    public string $playerId;

    /** The profession of which staff change the experience or upgrades. */
    public string $profession = 'mining';

    public string $amount = '';

    public string $activeProfession = '';

    public function mount(string $player): void
    {
        $this->playerId = $player;
        $this->activeProfession = $this->player()->professionState->active_profession->value ?? '';
    }

    public function changeExperience(bool $give, ChangePlayerProgression $changeProgression): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $this->validate([
            'profession' => ['required', Rule::enum(Profession::class)],
            'amount' => ['required', 'integer', 'between:1,'.ChangePlayerProgression::MAX_EXPERIENCE],
        ], attributes: ['profession' => __('dashboard.progression.profession'), 'amount' => 'EXP']);
        $changed = $changeProgression->addExperience(
            auth()->user(), $this->player(), Profession::from($this->profession), $give ? (int) $this->amount : -(int) $this->amount,
        );

        if ($changed) {
            $this->reset('amount');
        }
        $this->notify($changed);
    }

    public function resetUpgrades(ChangePlayerProgression $changeProgression): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $this->validate(['profession' => ['required', Rule::enum(Profession::class)]]);
        $this->notify($changeProgression->resetUpgrades(auth()->user(), $this->player(), Profession::from($this->profession)));
    }

    public function setProfession(ChangePlayerProgression $changeProgression): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $this->validate(['activeProfession' => ['required', Rule::enum(Profession::class)->only($this->available())]], attributes: [
            'activeProfession' => __('dashboard.progression.active_profession'),
        ]);
        $this->notify($changeProgression->setProfession(
            auth()->user(), $this->player(), Profession::from($this->activeProfession),
        ));
    }

    public function render()
    {
        $this->authorize(DashboardPermission::ViewPlayers->value);
        $player = $this->player();

        return $this->view([
            'professions' => ProfessionProgress::of($player),
            'income' => ResourceIncome::of($player),
            'canManage' => auth()->user()->can(DashboardPermission::ManageProgression->value),
            'allProfessions' => Profession::cases(),
            'available' => $this->available(),
        ]);
    }

    /** @return list<Profession> */
    private function available(): array
    {
        $settings = ProgressionSetting::query()->find(ProgressionSetting::ID);

        return $settings === null ? [] : array_values($settings->available_professions->all());
    }

    private function notify(bool $changed): void
    {
        if ($changed) {
            Toaster::success(__('dashboard.progression.player_saved'));
        } else {
            Toaster::info(__('dashboard.players.nothing_changed'));
        }
    }

    private function player(): Player
    {
        return Player::query()->findOrFail($this->playerId);
    }
};
