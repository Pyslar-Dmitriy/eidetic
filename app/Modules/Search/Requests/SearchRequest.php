<?php

namespace App\Modules\Search\Requests;

use App\Modules\Search\DTO\SearchQueryDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:1', 'max:512'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'exclude_needs_review' => ['sometimes', 'boolean'],
        ];
    }

    public function getDTO(): SearchQueryDTO
    {
        return new SearchQueryDTO(
            query: $this->validated('q'),
            userId: (int) Auth::id(),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
            excludeNeedsReview: (bool) $this->validated('exclude_needs_review', false),
        );
    }
}
