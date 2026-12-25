<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'feedbackType' => ['nullable', 'in:complaint,business'],
            'feedback_type' => ['nullable', 'in:complaint,business'],
            'complaintCategory' => ['nullable', 'string', 'max:120'],
            'complaint_category' => ['nullable', 'string', 'max:120'],
            'businessName' => ['nullable', 'string', 'max:150'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'disruptionType' => ['nullable', 'string', 'max:150'],
            'disruption_type' => ['nullable', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'attachment' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $type = $this->input('feedbackType', $this->input('feedback_type', 'complaint'));
            $businessName = trim((string) ($this->input('businessName') ?? $this->input('business_name') ?? ''));
            $disruptionType = trim((string) ($this->input('disruptionType') ?? $this->input('disruption_type') ?? ''));
            $complaintCat = trim((string) ($this->input('complaintCategory') ?? $this->input('complaint_category') ?? $this->input('category') ?? ''));

            if ($type === 'business') {
                if ($businessName === '') {
                    $v->errors()->add('businessName', 'Business name is required for business disruption reports.');
                }
                if ($disruptionType === '') {
                    $v->errors()->add('disruptionType', 'Disruption type is required for business disruption reports.');
                }
            } else {
                if ($complaintCat === '') {
                    $v->errors()->add('complaintCategory', 'Complaint category is required.');
                }
            }
        });
    }
}
