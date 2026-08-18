<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RespondLinkupRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'response' => ['required', 'string', 'in:interested,skip'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }
}
