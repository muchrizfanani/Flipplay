<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddMediaToCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->is($this->route('user')) ?? false;
    }

    public function rules(): array
    {
        return [
            'media_id' => ['required', 'integer', 'exists:media,id'],
        ];
    }
}
