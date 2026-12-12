<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShortUrlRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'url' => 'required|url|max:2048',
            'title' => ['nullable', 'string', 'max:255'],
            'code' => ['bail', 'nullable', 'string', 'min:1', 'max:32', 'regex:/\A[A-Za-z0-9-]+\z/', 'unique:short_urls,short'],
            'expires_at' => 'nullable|date|after:now',
        ];
    }
}
