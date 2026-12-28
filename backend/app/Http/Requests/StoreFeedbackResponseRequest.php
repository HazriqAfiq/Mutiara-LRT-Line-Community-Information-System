<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeedbackResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:5000'],
            'actionTaken' => ['nullable', 'string', 'max:1000'],
            'action_taken' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'in:pending,in_progress,resolved'],
        ];
    }
}
