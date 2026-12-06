<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommunityMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ($this->routeIs('communities.leave') || $this->user()->can('join', $this->route('community')));
    }

    public function rules(): array
    {
        return [];
    }
}
