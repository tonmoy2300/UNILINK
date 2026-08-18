<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RespondBloodRequestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }
}
