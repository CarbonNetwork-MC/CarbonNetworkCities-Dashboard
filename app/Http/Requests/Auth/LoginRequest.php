<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    use NormalizesEmail;

    private const int ATTEMPTS_PER_ACCOUNT = 5;

    private const int ATTEMPTS_PER_IP = 30;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Failed attempts count per account and IP address, and per IP address over all accounts.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $limits = [
            'login:'.$this->string('email').'|'.$this->ip() => self::ATTEMPTS_PER_ACCOUNT,
            'login:'.$this->ip() => self::ATTEMPTS_PER_IP,
        ];

        foreach ($limits as $key => $attempts) {
            if (RateLimiter::tooManyAttempts($key, $attempts)) {
                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }

        if (! Auth::attempt($this->safe()->only(['email', 'password']), $this->boolean('remember'))) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key);
            }

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear(array_key_first($limits));
    }
}
