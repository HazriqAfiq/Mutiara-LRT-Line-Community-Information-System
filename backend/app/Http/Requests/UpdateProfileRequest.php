<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Only these fields can change. Email, role and community type stay as registered. */
class UpdateProfileRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s\-()]{7,15}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['phone.regex' => 'Please provide a valid phone number.'];
    }
}
