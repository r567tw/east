<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => $this->isMethod('PATCH') ? 'sometimes|required|string|max:255' : 'required|string|max:255',
            'description' => ['nullable', 'string', 'max:255'],
            'long_description' => ['nullable', 'string', 'max:255'],
            'completed' => ['boolean'],
        ];
    }
}
