<?php

namespace App\Http\Requests;

use App\Http\Requests\Auth\NormalizesEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use NormalizesEmail;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $changesEmail = $this->input('email') !== $this->user()->email;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user())],
            'locale' => ['required', 'string', Rule::in(config('app.available_locales'))],
            // Whoever controls the email address can reset the password.
            'email_password' => $changesEmail ? ['required', 'string', 'current_password'] : ['nullable'],
        ];
    }
}
