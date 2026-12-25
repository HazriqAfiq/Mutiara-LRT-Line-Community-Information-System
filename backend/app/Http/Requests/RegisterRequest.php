<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'min:7', 'max:40'],
            'communityType' => ['nullable', 'in:Resident,Pedestrian,Commuter,Business Owner'],
            'community_type' => ['nullable', 'in:Resident,Pedestrian,Commuter,Business Owner'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }
}
