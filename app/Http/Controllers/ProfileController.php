<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\UpdateProfile;
use App\Actions\Auth\ChangePassword;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Masmerise\Toaster\Toaster;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', [
            'user' => $request->user(),
            'player' => $request->user()->accountLink?->player,
        ]);
    }

    public function update(UpdateProfileRequest $request, UpdateProfile $updateProfile): RedirectResponse
    {
        $locale = $request->validated('locale');
        $updateProfile->handle($request->user(), $request->validated('name'), $request->validated('email'), $locale);

        Toaster::success(__('dashboard.profile.saved', locale: $locale));

        return redirect()->route('profile.edit');
    }

    /** Ends the other sessions of the user. This session stays logged in. */
    public function updatePassword(UpdatePasswordRequest $request, ChangePassword $changePassword): RedirectResponse
    {
        $changePassword->handle($request->user(), $request->validated('password'));
        $request->session()->regenerate();

        Toaster::success(__('dashboard.profile.password_saved'));

        return redirect()->route('profile.edit');
    }
}
