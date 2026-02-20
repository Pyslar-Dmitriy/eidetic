<?php

namespace App\Modules\Vault\DTO;

use App\Modules\Vault\Enums\ContentType;
use App\Modules\Vault\Enums\RenderMode;

final readonly class SaveTextDTO
{
    private RenderMode $renderMode;

    public function __construct(
        private string $content,
        private ContentType $contentType,
        private string $pageUrl,
    )
    {
        $this->renderMode = $this->defaultRenderModeForType($this->contentType);
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getPageUrl(): string
    {
        return $this->pageUrl;
    }

    public function getContentType(): ContentType
    {
        return $this->contentType;
    }

    public function getRenderMode(): RenderMode
    {
        return $this->renderMode;
    }

    private function defaultRenderModeForType(ContentType $type): RenderMode
    {
        return match ($type) {
            ContentType::RICH => RenderMode::RICH,
            default => RenderMode::SAFE,
        };
    }
}
