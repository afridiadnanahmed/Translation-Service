<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $translationId = $this->route('translation');

        return [
            'key' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('translations')->where(function ($query) {
                    return $query->where('locale_id', $this->locale_id ?? $this->route('translation'));
                })->ignore($translationId),
            ],
            'locale_id' => 'sometimes|exists:locales,id',
            'value' => 'sometimes|string',
            'tags' => 'sometimes|array',
            'tags.*' => 'exists:tags,id',
        ];
    }

    public function messages(): array
    {
        return [
            'key.unique' => 'A translation with this key already exists for the selected locale.',
        ];
    }
}
