<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'key' => 'sometimes|string|max:255',
            'value' => 'sometimes|string|max:255',
            'locale_id' => 'sometimes|exists:locales,id',
            'locale_code' => 'sometimes|string|max:10',
            'tag_id' => 'sometimes|exists:tags,id',
            'tag' => 'sometimes|string|max:100',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ];
    }
}
