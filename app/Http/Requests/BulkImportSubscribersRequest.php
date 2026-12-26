<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkImportSubscribersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:csv,txt|max:10240', // 10MB max
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => [Rule::exists('tags', 'id')->where(function ($query) {
                $query->where('user_id', $this->user()->id);
            })],
        ];
    }
}
