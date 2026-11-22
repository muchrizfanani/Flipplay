<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($this->route('media')),
            ],
            'type' => ['sometimes', 'required', 'string', 'in:anime,manga'],
            'genre' => ['sometimes', 'nullable', 'string', 'max:255'],
            'rating' => ['sometimes', 'nullable', 'numeric', 'between:0,10'],
            'release_year' => ['sometimes', 'nullable', 'integer', 'between:1900,2100'],
            'total_episodes' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'studio' => ['sometimes', 'nullable', 'string', 'max:255'],
            'total_chapters' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'author' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
