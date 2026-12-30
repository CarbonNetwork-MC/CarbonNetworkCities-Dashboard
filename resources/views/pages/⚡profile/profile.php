<?php

use App\Actions\Accounts\UnlinkPlayer;
use App\Actions\Accounts\UpdateProfile;
use App\Actions\Auth\ChangePassword;
use App\Support\AccountChangeLimit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $locale = '';

    public string $email_password = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->locale = $user->locale ?? app()->getLocale();
    }

    public function save(UpdateProfile $updateProfile): void
    {
        AccountChangeLimit::hit(auth()->user(), 'name');
        $user = auth()->user();
        $this->name = trim($this->name);
        // Email addresses are stored in lower case, so the same address cannot register twice.
        $this->email = Str::lower(trim($this->email));

        try {
            $this->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
                'locale' => ['required', 'string', Rule::in(config('app.available_locales'))],
                // Whoever controls the email address can reset the password.
                'email_password' => $this->email !== $user->email ? ['required', 'string', 'current_password'] : ['nullable'],
            ]);
        } finally {
            // A password is never sent back to the browser.
            $this->reset('email_password');
        }

        $updateProfile->handle($user, $this->name, $this->email, $this->locale);

        Toaster::success(__('dashboard.profile.saved', locale: $this->locale));
        $this->redirectRoute('profile.edit');
    }

    /** Ends the other sessions of the user. This session stays logged in. */
    public function changePassword(ChangePassword $changePassword): void
    {
        AccountChangeLimit::hit(auth()->user(), 'current_password');

        try {
            $password = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', 'confirmed', Password::defaults()],
            ])['password'];
        } finally {
            $this->reset('current_password', 'password', 'password_confirmation');
        }

        $changePassword->handle(auth()->user(), $password);
        // The auth.session middleware already checked the old password, and stores the new one at the next request.
        session()->forget('password_hash_'.Auth::getDefaultDriver());
        session()->regenerate();

        Toaster::success(__('dashboard.profile.password_saved'));
        $this->redirectRoute('profile.edit');
    }

    public function unlink(UnlinkPlayer $unlinkPlayer): void
    {
        $unlinkPlayer->handle(auth()->user());

        Toaster::success(__('dashboard.link.unlinked'));
        $this->redirectRoute('link.create');
    }

    public function render()
    {
        return $this->view(['player' => auth()->user()->accountLink?->player])->title(__('dashboard.profile.title'));
    }
};
