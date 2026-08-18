<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JoinClubRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'request_message' => ['nullable', 'string', 'max:500'],
        ];
    }
}
