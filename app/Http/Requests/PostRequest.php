<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasVerifiedEmail() ?? false;
    }

    public function rules(): array
    {
        return ['title' => 'required|string|min:5|max:200', 'summary' => 'nullable|string|max:500', 'type' => 'required|in:discussion,study_note,review,reference_share', 'community_id' => 'nullable|integer|exists:communities,id', 'academic_area_id' => 'required|integer|exists:academic_areas,id', 'book_id' => 'nullable|integer|exists:books,id', 'content' => 'required|array', 'status' => 'required|in:draft,published,archived', 'visibility' => 'required|in:public,private', 'tags' => 'array|max:8', 'tags.*' => 'string|max:30', 'references' => 'array|max:30', 'references.*.type' => 'required|in:book,article,website,other', 'references.*.author' => 'required|string|max:200', 'references.*.title' => 'required|string|max:250', 'references.*.year' => 'nullable|integer|min:1000|max:2100', 'references.*.publisher' => 'nullable|string|max:200', 'references.*.doi' => 'nullable|string|max:200', 'references.*.isbn' => 'nullable|string|max:20', 'references.*.url' => 'nullable|url:https|max:255', 'references.*.accessed_at' => 'nullable|date'];
    }
}
