<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompetitionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'date' => ['nullable', 'date', 'after_or_equal:today'],
            'max_participants' => ['nullable', 'integer', 'min:1'],
            'prize_pool' => ['nullable', 'string', 'max:100'],
        ];
    }
}
