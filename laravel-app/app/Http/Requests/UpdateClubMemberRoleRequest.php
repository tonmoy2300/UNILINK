<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClubMemberRoleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'role' => ['required', 'in:member,admin,moderator'],
        ];
    }
}
