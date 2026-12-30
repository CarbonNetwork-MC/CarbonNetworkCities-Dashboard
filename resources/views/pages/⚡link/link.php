<?php

use App\Actions\Accounts\LinkPlayer;
use App\Support\AccountChangeLimit;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    public string $code = '';

    public function mount(): void
    {
        if (auth()->user()->accountLink !== null) {
            $this->redirectRoute('dashboard');
        }
    }

    public function link(LinkPlayer $linkPlayer): void
    {
        AccountChangeLimit::hit(auth()->user(), 'code');
        $this->validate(['code' => ['required', 'string', 'max:32']]);
        $link = $linkPlayer->handle(auth()->user(), $this->code);

        Toaster::success(__('dashboard.link.linked', ['username' => $link->player->username]));
        $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return $this->view()->title(__('dashboard.link.title'));
    }
};
