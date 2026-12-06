<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommunityIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'integer', 'exists:academic_areas,id'],
            'per_page' => ['nullable', 'integer', Rule::in([12, 24, 48])],
        ];
    }
}
