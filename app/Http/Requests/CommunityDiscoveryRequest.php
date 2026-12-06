<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommunityDiscoveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'integer', Rule::exists('academic_areas', 'id')->where('active', true)],
            'course' => ['nullable', 'string', 'max:200'],
            'interests' => ['sometimes', 'array', 'max:20'],
            'interests.*' => ['integer', 'distinct', Rule::exists('academic_areas', 'id')->where('active', true)],
            'selected' => ['sometimes', 'array', 'max:30'],
            'selected.*' => ['integer', 'distinct'],
            'empty_interests' => ['sometimes', 'boolean'],
        ];
    }
}
