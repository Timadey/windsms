<?php

namespace App\Http\Requests;

use App\Support\NigerianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['phone_number' => NigerianPhone::normalise((string) $this->input('phone_number'))]);
    }

    public function rules(): array
    {
        return [
            'phone_number' => ['required'],
            'name' => ['nullable', 'string', 'max:100'],
            'tag_ids' => ['sometimes', 'nullable', 'array'],
            'tag_ids.*' => [Rule::exists('tags', 'id')->where('user_id', $this->user()->id)],
        ];
    }

    public function messages(): array
    {
        return ['phone_number.required' => 'Enter a Nigerian mobile number, like 0803 456 7890.'];
    }
}
