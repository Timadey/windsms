<?php

namespace App\Http\Requests;

use App\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique(Tag::class)->where('user_id', $this->user()->id)->ignore($this->route('tag'))],
            'color' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
        ];
    }

    public function messages(): array
    {
        return ['name.required' => 'Give the group a name.', 'name.unique' => 'You already have a group with this name.'];
    }
}
