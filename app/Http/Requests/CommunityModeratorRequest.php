<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommunityModeratorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assignModerators', $this->route('community')) ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'action' => ['required', Rule::in(['assign', 'remove'])],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
