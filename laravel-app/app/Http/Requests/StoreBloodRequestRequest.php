<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBloodRequestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'blood_group' => ['required', 'string', 'in:O+,O-,A+,A-,B+,B-,AB+,AB-'],
            'urgency' => ['required', 'string', 'in:Normal,High,Critical'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
