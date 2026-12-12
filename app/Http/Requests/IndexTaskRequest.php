<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tag' => ['sometimes', 'nullable', 'string', 'max:255'],
            'completed' => ['sometimes', 'required', 'in:0,1'],
        ];
    }

    public function tagFilter(): ?string
    {
        return array_key_exists('tag', $this->validated()) ? ($this->validated('tag') ?? '') : null;
    }

    public function completedFilter(): ?bool
    {
        $completed = $this->validated('completed');

        return $completed === null ? null : (bool) $completed;
    }
}
