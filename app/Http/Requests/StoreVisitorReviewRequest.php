<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisitorReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): string
    {
        return rtrim(route('home'), '/').'/#visitor-review';
    }

    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:160'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_text' => ['required', 'string', 'min:10', 'max:4000'],
            'consent_confirmed' => ['accepted'],
            'website' => ['nullable', 'max:0'],
        ];
    }
}
