<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\LinkPlayer;
use App\Actions\Accounts\UnlinkPlayer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Masmerise\Toaster\Toaster;

class AccountLinkController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        return $request->user()->accountLink === null
            ? view('link')
            : redirect()->route('dashboard');
    }

    public function store(Request $request, LinkPlayer $linkPlayer): RedirectResponse
    {
        $code = $request->validate(['code' => ['required', 'string', 'max:32']])['code'];
        $link = $linkPlayer->handle($request->user(), $code);

        Toaster::success(__('dashboard.link.linked', ['username' => $link->player->username]));

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request, UnlinkPlayer $unlinkPlayer): RedirectResponse
    {
        $unlinkPlayer->handle($request->user());

        Toaster::success(__('dashboard.link.unlinked'));

        return redirect()->route('link.create');
    }
}
