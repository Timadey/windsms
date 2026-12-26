<?php

namespace App\Http\Requests;

use App\Enums\SmsRoute;
use App\Models\SenderId;
use App\Support\NigerianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSingleSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** People write numbers as 0803 456 7890 or +234 803 456 7890. */
    protected function prepareForValidation(): void
    {
        if (filled($this->phone_number)) {
            $this->merge(['phone_number' => NigerianPhone::normalise($this->phone_number) ?? $this->phone_number]);
        }
    }

    public function rules(): array
    {
        return [
            'route' => ['sometimes', Rule::enum(SmsRoute::class)],
            // Without one, promo messages go out under the shared name, if there is one.
            'sender_id' => [Rule::requiredIf($this->input('route') === SmsRoute::Corporate->value || ! SenderId::shared()), 'nullable', Rule::exists('sender_ids')->where(function ($query) {
                $query->where('user_id', $this->user()->id)->where('status', 'approved');

                if ($this->input('route') === SmsRoute::Corporate->value) {
                    $query->whereNotNull('corporate_approved_at');
                }
            })],
            'recipient_type' => 'required|in:manual,subscriber',
            'phone_number' => 'required_if:recipient_type,manual|nullable|string|min:11|max:11|regex:/^0[789][01]\d{8}$/',
            'subscriber_id' => ['required_if:recipient_type,subscriber', 'nullable', Rule::exists('subscribers', 'id')->where(function ($query) {
                $query->where('user_id', $this->user()->id);
            })],
            'message' => ['required', 'string', StoreCampaignRequest::fits(...)],
        ];
    }

    public function messages(): array
    {
        return [
            'sender_id.required' => 'You need your own approved sender ID to send this.',
            'phone_number.*' => 'Enter a Nigerian mobile number, like 0803 456 7890.',
            'subscriber_id.*' => 'Choose someone from your contacts.',
            'message.required' => 'Write your message first.',
            'sender_id.exists' => 'This sender ID is not approved for the selected route.',
        ];
    }
}
