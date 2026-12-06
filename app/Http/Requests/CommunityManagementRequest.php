<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommunityManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', $this->route('community')) ?? false;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'rules' => ['required', 'string', 'min:20', 'max:10000'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
