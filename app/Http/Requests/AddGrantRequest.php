<?php

namespace App\Http\Requests;

use App\Actions\Grants\AddGrant;
use Illuminate\Foundation\Http\FormRequest;

class AddGrantRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:16'],
            'item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'between:1,'.AddGrant::MAX_QUANTITY],
            'request_id' => ['required', 'uuid'],
        ];
    }
}
