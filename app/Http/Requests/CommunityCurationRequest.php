<?php

namespace App\Http\Requests;

use App\Models\Community;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommunityCurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('curate', Community::class) ?? false;
    }

    public function rules(): array
    {
        $area = $this->routeIs('communities.catalog.area');

        return [
            'academic_area_id' => [$area ? 'required' : 'prohibited', 'integer', Rule::exists('academic_areas', 'id')->where('active', true)],
            'source_id' => [$area ? 'prohibited' : 'required', 'integer', 'exists:communities,id'],
            'target_id' => [$area ? 'prohibited' : 'required', 'integer', 'different:source_id', 'exists:communities,id'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
