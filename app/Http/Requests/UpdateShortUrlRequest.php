<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateShortUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update-short-url', $this->route('short_url'));
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'expires_at' => 'nullable|date|after:now',
        ];
    }
}
