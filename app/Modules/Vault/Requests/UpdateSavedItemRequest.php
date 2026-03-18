<?php

namespace App\Modules\Vault\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSavedItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_description' => ['sometimes', 'nullable', 'string', 'max:65535'],
            'user_keywords'    => ['sometimes', 'nullable', 'array'],
            'user_keywords.*'  => ['string', 'max:128'],
        ];
    }
}