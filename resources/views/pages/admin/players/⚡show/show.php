<?php

use App\Actions\Players\AddPlayerPrefix;
use App\Actions\Players\RemovePlayerPrefix;
use App\Actions\Players\SetPlayerColors;
use App\Actions\Players\SetPlayerOrigin;
use App\Enums\ChatColorType;
use App\Enums\DashboardPermission;
use App\Models\ChatColor;
use App\Models\Country;
use App\Models\Language;
use App\Models\Player;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    #[Locked]
    public string $playerId;

    public string $country = '';

    public string $language = '';

    public string $prefix = '';

    public ChatColorType $colorType = ChatColorType::Chat;

    public function mount(string $player): void
    {
        $this->playerId = $player;
        $this->country = (string) $this->player()->country_id;
        $this->language = (string) $this->player()->language_id;
    }

    public function saveOrigin(SetPlayerOrigin $setPlayerOrigin): void
    {
        $this->authorize(DashboardPermission::ManagePlayers->value);
        $this->validate([
            'country' => ['required', 'integer', Rule::exists('countries', 'id')],
            'language' => ['required', 'integer', Rule::exists('languages', 'id')->whereIn('iso', config('cities.languages'))],
        ], attributes: ['country' => __('dashboard.player.country'), 'language' => __('dashboard.player.language')]);
        $changed = $setPlayerOrigin->handle(
            auth()->user(), $this->player(),
            Country::query()->findOrFail($this->country), Language::query()->findOrFail($this->language),
        );

        if ($changed) {
            Toaster::success(__('dashboard.players.origin_saved'));
        } else {
            Toaster::info(__('dashboard.players.nothing_changed'));
        }
    }

    public function addPrefix(AddPlayerPrefix $addPlayerPrefix): void
    {
        $this->authorize(DashboardPermission::ManagePlayers->value);
        $this->prefix = trim($this->prefix);
        $this->validate(
            ['prefix' => ['required', 'string', 'max:'.AddPlayerPrefix::MAX_LENGTH, 'regex:'.AddPlayerPrefix::PATTERN]],
            ['prefix.regex' => __('dashboard.players.prefix_format')],
            ['prefix' => __('dashboard.player.prefix')],
        );

        if (! $addPlayerPrefix->handle(auth()->user(), $this->player(), $this->prefix)) {
            $this->addError('prefix', __('dashboard.players.prefix_owned'));

            return;
        }

        $this->reset('prefix');
        Toaster::success(__('dashboard.players.prefix_added'));
    }

    public function removePrefix(int $prefixId, RemovePlayerPrefix $removePlayerPrefix): void
    {
        $this->authorize(DashboardPermission::ManagePlayers->value);

        if ($removePlayerPrefix->handle(auth()->user(), $this->player(), $prefixId)) {
            Toaster::success(__('dashboard.players.prefix_removed'));
        } else {
            Toaster::error(__('dashboard.players.prefix_not_owned'));
        }
    }

    /** Gives or takes one color, or all of them without an ID. */
    public function setColors(bool $give, SetPlayerColors $setPlayerColors, ?int $colorId = null): void
    {
        $this->authorize(DashboardPermission::ManagePlayers->value);
        $colors = ChatColor::query()->when($colorId, fn ($query) => $query->whereKey($colorId))->orderBy('id')->get();
        $changed = $setPlayerColors->handle(auth()->user(), $this->player(), $this->colorType, $colors, $give);

        if ($changed > 0) {
            Toaster::success(trans_choice('dashboard.players.'.($give ? 'colors_added' : 'colors_removed'), $changed));
        } else {
            Toaster::info(__('dashboard.players.nothing_changed'));
        }
    }

    public function render()
    {
        $player = $this->player();
        $canManage = auth()->user()->can(DashboardPermission::ManagePlayers->value);
        $owned = $player->chatColors()->where('type', $this->colorType->value)->pluck('selected', 'color_id');

        return $this->view([
            'player' => $player,
            'user' => $player->accountLink?->user,
            'pastUsernames' => $player->pastUsernames()->latest('id')->pluck('past_username'),
            'canManage' => $canManage,
            'countries' => $canManage ? Country::query()->orderBy('name')->pluck('name', 'id') : collect(),
            'languages' => $canManage
                ? Language::query()->whereIn('iso', config('cities.languages'))->orderBy('name')->pluck('name', 'id')
                : collect(),
            'plots' => $player->ownedPlots()->get()->concat($player->memberPlots()->get())->sortBy('code'),
            'prefixes' => $player->prefixes()->orderBy('id')->get(),
            'colorTypes' => ChatColorType::cases(),
            'owned' => $owned,
            // Without the right to change them, only the colors of the player matter.
            'colors' => ChatColor::query()
                ->unless($canManage, fn ($query) => $query->whereKey($owned->keys()))
                ->orderBy('id')->get(),
        ])->title($player->username);
    }

    private function player(): Player
    {
        return Player::query()->findOrFail($this->playerId);
    }
};
