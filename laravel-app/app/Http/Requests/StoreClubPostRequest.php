<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClubPostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:2000'],
            'is_announcement' => ['sometimes', 'boolean'],
        ];
    }
}
