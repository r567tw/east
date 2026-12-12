<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexTaskRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'completed' => ['sometimes', 'required', 'in:0,1'],
        ];
    }

    public function completedFilter(): ?bool
    {
        $completed = $this->validated('completed');

        return $completed === null ? null : (bool) $completed;
    }
}
