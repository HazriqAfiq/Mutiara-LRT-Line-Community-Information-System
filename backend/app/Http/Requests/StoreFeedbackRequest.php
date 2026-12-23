<?php

namespace App\Http\Requests;

use App\Models\Feedback;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()->cannot('create', Feedback::class)) {
            return false;
        }

        if ($this->isBusinessReport() && $this->user()->cannot('createBusinessReport', Feedback::class)) {
            throw new AuthorizationException('Only Business Owner accounts can submit a business disruption report.');
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        // Browsers send line breaks in form data as two characters, but the form counts one.
        if (is_string($this->description)) {
            $this->merge(['description' => str_replace("\r\n", "\n", $this->description)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'feedbackType' => ['required', Rule::in(['complaint', 'business'])],
            'title' => ['required', 'string', 'max:150'],
            'complaintCategory' => [
                'exclude_unless:feedbackType,complaint',
                'required',
                Rule::in(array_keys(Feedback::COMPLAINT_CATEGORIES)),
            ],
            'businessName' => ['exclude_unless:feedbackType,business', 'required', 'string', 'max:150'],
            'disruptionType' => [
                'exclude_unless:feedbackType,business',
                'required',
                Rule::in(Feedback::DISRUPTION_TYPES),
            ],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'feedbackType' => 'feedback type',
            'complaintCategory' => 'complaint category',
            'businessName' => 'business name',
            'disruptionType' => 'disruption type',
        ];
    }

    /**
     * Validated input as feedback table columns.
     *
     * @return array<string, string|null>
     */
    public function feedbackData(): array
    {
        $data = $this->validated();

        return [
            'feedback_type' => $data['feedbackType'],
            'title' => $data['title'],
            'category' => $this->isBusinessReport()
                ? Feedback::BUSINESS_CATEGORY
                : Feedback::COMPLAINT_CATEGORIES[$data['complaintCategory']],
            'complaint_category' => $data['complaintCategory'] ?? null,
            'business_name' => $data['businessName'] ?? null,
            'disruption_type' => $data['disruptionType'] ?? null,
            'location' => $data['location'],
            'description' => $data['description'],
        ];
    }

    private function isBusinessReport(): bool
    {
        return $this->input('feedbackType') === 'business';
    }
}
