<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\ProtectedNames;
use Illuminate\Foundation\Http\FormRequest;

class StoreSenderIdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::rulesFor($this->user());
    }

    /** The same for the dashboard and the API. */
    public static function rulesFor(User $user): array
    {
        return [
            'sender_id' => [
                'required',
                'string',
                'max:11',
                'regex:/^[A-Za-z0-9 ]+$/', // Only alphanumeric
                'unique:sender_ids,sender_id,NULL,id,user_id,'.$user->id,
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (is_string($value) && $brand = ProtectedNames::match($value)) {
                        $fail("This looks like {$brand}, which is a protected name. If it is yours, contact support.");
                    }
                },
            ],
            'purpose' => 'required|string|max:500',
        ];
    }

    public function messages(): array
    {
        return self::wording();
    }

    public static function wording(): array
    {
        return [
            'sender_id.regex' => 'Sender ID must contain only letters, numbers and spaces.',
            'sender_id.unique' => 'You have already applied for this sender ID.',
        ];
    }
}
