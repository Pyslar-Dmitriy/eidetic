<?php

namespace App\Modules\Vault\Requests;

use App\Modules\Vault\Enums\ContentType;
use App\Modules\Vault\DTO\SaveTextDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => [
                'required',
                'string',
                'min:1',
                'max:1048576', // 1 MB
            ],
            'content_type' => [
                'nullable',
                Rule::in(ContentType::values()),
            ],
            'pageUrl'   => ['nullable', 'string', 'max:2048'],
        ];
    }

    public function getDTO(): SaveTextDTO
    {
        return new SaveTextDTO(
            $this->validated('content'),
            ContentType::from($this->validated('content_type', ContentType::AUTO)),
            $this->validated('pageUrl') ?? ''
        );
    }

    protected function prepareForValidation(): void
    {
        $content = $this->input('content');

        if (!$this->filled('content_type') || $this->input('content_type') === ContentType::AUTO->value) {
            $this->merge([
                'content_type' => $this->detectContentType($content)->value,
            ]);
        }
    }

    private function detectContentType(string $content): ContentType
    {
        $trimmed = trim($content);

        if ($this->looksLikeJson($trimmed)) {
            return ContentType::JSON;
        }

        if ($this->looksLikeXml($trimmed)) {
            return ContentType::XML;
        }

        if ($this->looksLikeHtml($trimmed)) {
            return ContentType::HTML;
        }

        if ($this->looksLikeCode($trimmed)) {
            return ContentType::CODE;
        }

        if ($this->looksLikeRichText($trimmed)) {
            return ContentType::RICH;
        }

        return ContentType::PLAIN;
    }

    private function looksLikeJson(string $content): bool
    {
        if (!str_starts_with($content, '{') && !str_starts_with($content, '[')) {
            return false;
        }

        json_decode($content);

        return json_last_error() === JSON_ERROR_NONE;
    }

    private function looksLikeXml(string $content): bool
    {
        if (!str_starts_with($content, '<')) {
            return false;
        }

        libxml_use_internal_errors(true);
        simplexml_load_string($content);
        $errors = libxml_get_errors();
        libxml_clear_errors();

        return empty($errors);
    }

    private function looksLikeHtml(string $content): bool
    {
        return preg_match('/<\/?[a-z][\s\S]*>/i', $content) === 1;
    }

    private function looksLikeCode(string $content): bool
    {
        return preg_match(
                '/(\bfunction\b|\bclass\b|\bSELECT\b|\bINSERT\b|\bUPDATE\b|\bDELETE\b|=>|==|===|!=|\$\w+|\{|\})/i',
                $content
            ) === 1;
    }

    private function looksLikeRichText(string $content): bool
    {
        return preg_match('/(\*\*.+\*\*|__.+__|\*.+\*|_.+_|`.+`)/', $content) === 1;
    }
}
