<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubscriberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone_number' => 'required|string',
            'name' => 'nullable|string|max:255',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => [Rule::exists('tags', 'id')->where(function ($query) {
                $query->where('user_id', $this->user()->id);
            })],
        ];
    }
}
