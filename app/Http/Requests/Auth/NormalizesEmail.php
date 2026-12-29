<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Str;

/** Email addresses are stored in lower case, so the same address cannot register twice. */
trait NormalizesEmail
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }
}
