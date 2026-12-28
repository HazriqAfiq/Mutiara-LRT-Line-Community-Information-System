<?php

namespace App\Http\Requests;

use App\Models\Feedback;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The account can change in another tab while the form is open. This only stops the
        // request. The owner is always the signed-in user.
        if ($this->filled('accountId') && $this->input('accountId') != $this->user()->id) {
            abort(409, 'This browser is now signed in to another account. Sign in to your own account again before sending.');
        }

        if ($this->user()->cannot('create', Feedback::class)) {
            throw new AuthorizationException('Administrator accounts cannot submit feedback.');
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
            'submissionId' => ['nullable', 'string', 'alpha_dash', 'max:64'],
            'attachment' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            // A value of the wrong type already has its own error from rules().
            $text = fn (string ...$keys) => collect($keys)
                ->map(fn (string $key) => $this->input($key))
                ->first(fn ($value) => is_string($value) && trim($value) !== '');

            if ($this->isBusinessReport()) {
                $disruptionType = $text('disruptionType', 'disruption_type');

                if ($text('businessName', 'business_name') === null) {
                    $v->errors()->add('businessName', 'Business name is required for business disruption reports.');
                }
                if ($disruptionType === null) {
                    $v->errors()->add('disruptionType', 'Disruption type is required for business disruption reports.');
                } elseif (! in_array($disruptionType, Feedback::DISRUPTION_TYPES, true)) {
                    $v->errors()->add('disruptionType', 'Please select a disruption type from the list.');
                }
            } else {
                $category = $text('complaintCategory', 'complaint_category', 'category');

                if ($category === null) {
                    $v->errors()->add('complaintCategory', 'Complaint category is required.');
                } elseif (! array_key_exists($category, Feedback::COMPLAINT_CATEGORIES)) {
                    $v->errors()->add('complaintCategory', 'Please select a complaint category from the list.');
                }
            }
        });
    }

    /** Same order as FeedbackController::store(), so the permission check cannot be skipped. */
    private function isBusinessReport(): bool
    {
        return ($this->input('feedbackType') ?? $this->input('feedback_type')) === 'business';
    }
}
