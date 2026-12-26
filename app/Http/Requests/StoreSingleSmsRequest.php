<?php

namespace App\Http\Requests;

use App\Enums\SmsRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSingleSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'route' => ['sometimes', Rule::enum(SmsRoute::class)],
            'sender_id' => ['required', Rule::exists('sender_ids')->where(function ($query) {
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
            'message' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'sender_id.exists' => 'This sender ID is not approved for the selected route.',
        ];
    }
}
