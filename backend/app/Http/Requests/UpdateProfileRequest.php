<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'communityType' => ['nullable', 'in:Resident,Pedestrian,Commuter,Business Owner'],
            'community_type' => ['nullable', 'in:Resident,Pedestrian,Commuter,Business Owner'],
        ];
    }
}
