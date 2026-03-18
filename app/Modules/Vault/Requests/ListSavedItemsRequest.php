<?php

namespace App\Modules\Vault\Requests;

use App\Modules\Vault\Enums\SourceType;
use Illuminate\Foundation\Http\FormRequest;

class ListSavedItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sourceValues = implode(',', array_map(fn ($c) => $c->value, SourceType::cases()));

        return [
            'type'         => ['nullable', 'string', "in:{$sourceValues}"],
            'tag'          => ['nullable', 'string', 'max:128'],
            'category'     => ['nullable', 'string', 'max:128'],
            'needs_review' => ['nullable', 'boolean'],
            'sort'         => ['nullable', 'string', 'in:created_at_asc,created_at_desc'],
            'page'         => ['nullable', 'integer', 'min:1'],
            'per_page'     => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}