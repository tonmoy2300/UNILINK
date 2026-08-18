<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLinkupRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', 'in:study_group,hangout,team_finding'],
            'location' => ['nullable', 'string', 'max:100'],
            'starts_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}
