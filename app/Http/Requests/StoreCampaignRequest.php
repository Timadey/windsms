<?php

namespace App\Http\Requests;

use App\Enums\SmsRoute;
use App\Models\CampaignDraft;
use App\Models\SenderId;
use App\Services\Sms\SmsText;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sends the user's draft. The browser only adds the price it showed them.
 */
class StoreCampaignRequest extends FormRequest
{
    public CampaignDraft $draft;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->draft = CampaignDraft::of($this->user());
        $this->replace(['quoted_kobo' => $this->input('quoted_kobo')] + $this->draft->toCampaign());
    }

    /** A rule for message text: long ones cost a lot and are often cut off. */
    public static function fits(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && SmsText::pages($value) > SmsText::MAX_PAGES) {
            $fail('Your message is too long. The most is '.SmsText::MAX_PAGES.' pages.');
        }
    }

    public function rules(): array
    {
        return [
            'quoted_kobo' => ['nullable', 'integer'],
            'name' => 'required|string|max:255',
            'message' => ['required', 'string', self::fits(...)],
            'versions' => ['nullable', 'array', 'max:10'],
            'versions.*' => ['string', self::fits(...)],
            'route' => ['required', Rule::enum(SmsRoute::class)],
            // Without one, promo messages go out under the shared name, if there is one.
            'sender_id' => [Rule::requiredIf($this->input('route') === SmsRoute::Corporate->value || ! SenderId::shared()), 'nullable', Rule::exists('sender_ids')->where(function (Builder $query) {
                $query->where('user_id', $this->user()->id)->where('status', 'approved');

                if ($this->input('route') === SmsRoute::Corporate->value) {
                    $query->whereNotNull('corporate_approved_at');
                }
            })],
            'recipient_type' => 'required|in:all,tags,manual',
            'tag_ids' => 'required_if:recipient_type,tags|nullable|array',
            // A group deleted since then must not be skipped silently.
            'tag_ids.*' => [Rule::exists('tags', 'id')->where('user_id', $this->user()->id)],
            'phone_numbers' => 'required_if:recipient_type,manual|nullable|array',
            'phone_numbers.*' => ['regex:/^0[789][01]\d{8}$/'],
            'dispatch_at' => 'nullable|date|after:now',
            'dispatch_now' => 'boolean',
            'is_recurring' => 'boolean',
            'recurrence_type' => 'nullable|in:daily,weekly,monthly,custom',
            'recurrence_interval' => 'nullable|integer|min:1|max:365',
            'recurrence_end_date' => 'nullable|date|after:dispatch_at',
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Write your message first.',
            'sender_id.required' => $this->input('route') === SmsRoute::Corporate->value
                ? 'The corporate route needs a sender ID approved for corporate use.'
                : 'You need your own approved sender ID to send this.',
            'sender_id.exists' => 'This sender ID is not approved for the selected route.',
            'recipient_type.required' => 'Choose who should get it.',
            'tag_ids.required_if' => 'Choose at least one group.',
            'tag_ids.*.exists' => 'One of the groups you chose no longer exists. Check who should get it.',
            'phone_numbers.required_if' => 'Add at least one phone number.',
            'dispatch_at.after' => 'The time you picked has passed. Pick a new one.',
            'recurrence_end_date.after' => 'The last day must be after the first message.',
        ];
    }
}
