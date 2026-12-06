<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:100', 'username' => ['required', 'regex:/^[a-z0-9_]{3,30}$/', Rule::unique('users')->ignore($this->user()->id)], 'bio' => 'nullable|string|max:1500', 'academic_type' => 'nullable|in:undergraduate,postgraduate,professor,researcher,professional,other', 'institution' => 'nullable|string|max:200', 'course' => 'nullable|string|max:200', 'education' => 'nullable|string|max:250', 'location' => 'nullable|string|max:100', 'lattes_url' => ['nullable', 'url:https', 'starts_with:https://lattes.cnpq.br/', 'max:255'], 'orcid' => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'], 'website' => 'nullable|url:https|max:255', 'searchable' => 'boolean', 'show_location' => 'boolean', 'notifications_enabled' => 'boolean', 'interests' => 'array|max:20', 'interests.*' => ['integer', 'distinct', Rule::exists('academic_areas', 'id')->where('active', true)], 'communities' => 'array|max:30', 'communities.*' => ['integer', 'distinct', Rule::exists('communities', 'id')->where('active', true)->whereNull('canonical_community_id')], 'sync_communities' => 'sometimes|boolean', 'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'];
    }
}
