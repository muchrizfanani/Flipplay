<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', 'unique:media,title'],
            'type' => ['required', 'string', 'in:anime,manga'],
            'genre' => ['nullable', 'string', 'max:255'],
            'rating' => ['nullable', 'numeric', 'between:0,10'],
            'release_year' => ['nullable', 'integer', 'between:1900,2100'],
            'total_episodes' => ['nullable', 'integer', 'min:1'],
            'studio' => ['nullable', 'string', 'max:255'],
            'total_chapters' => ['nullable', 'integer', 'min:1'],
            'author' => ['nullable', 'string', 'max:255'],
        ];
    }
}
