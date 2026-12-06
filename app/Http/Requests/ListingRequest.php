<?php

namespace App\Http\Requests;

use App\Domains\Marketplace\Isbn;
use Illuminate\Foundation\Http\FormRequest;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasVerifiedEmail() ?? false;
    }

    public function rules(): array
    {
        return ['book_id' => 'nullable|integer|exists:books,id', 'book_edition_id' => 'nullable|integer|exists:book_editions,id', 'title' => 'required_without:book_id|nullable|string|max:250', 'authors' => 'required_without:book_id|nullable|string|max:500', 'isbn' => ['nullable', 'string', function ($attribute, $value, $fail) {
            if (! Isbn::valid($value)) {
                $fail('ISBN inválido.');
            }
        }], 'publisher' => 'nullable|string|max:200', 'year' => 'nullable|integer|min:1000|max:2100', 'academic_area_id' => 'nullable|integer|exists:academic_areas,id', 'description' => 'required|string|min:10|max:5000', 'price_cents' => 'required|integer|min:1|max:100000000', 'condition' => 'required|in:new,like_new,good,fair', 'city' => 'required|string|max:100', 'state' => 'required|in:AC,AL,AP,AM,BA,CE,DF,ES,GO,MA,MT,MS,MG,PA,PB,PR,PE,PI,RJ,RN,RS,RO,RR,SC,SP,SE,TO', 'pickup' => 'required|boolean', 'shipping' => 'required|boolean', 'status' => 'required|in:draft,active,reserved,sold,inactive', 'images' => 'array|max:6', 'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096'];
    }

    public function after(): array
    {
        return [function ($validator) {
            if (! $this->boolean('pickup') && ! $this->boolean('shipping')) {
                $validator->errors()->add('pickup', 'Selecione retirada ou envio.');
            }
        }];
    }
}
