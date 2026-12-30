<?php

use App\Models\ChatColor;
use App\Models\PlayerChatColor;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'colors' => ChatColor::query()
                ->addSelect(['players_count' => PlayerChatColor::query()
                    ->select(DB::raw('COUNT(DISTINCT player_uuid)'))
                    ->whereColumn('color_id', 'chat_colors.id')])
                ->orderBy('id')->get(),
        ])->title(__('dashboard.lists.colors.title'));
    }
};
