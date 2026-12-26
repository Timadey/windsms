<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Support\NigerianPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => NigerianPhone::normalise($this->input('phone')) ?? $this->input('phone')]);
        }
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter your password to change your email.',
            'phone.regex' => 'Enter a Nigerian mobile number, like 0803 456 7890.',
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'business_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'regex:/^0[789][01]\d{8}$/'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            // Whoever controls the email can reset the password, so an open
            // screen is not enough to change it.
            'current_password' => $this->input('email') === $this->user()->email
                ? ['exclude']
                : ['required', 'current_password'],
        ];
    }
}
