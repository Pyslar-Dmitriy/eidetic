<?php

namespace App\Modules\Vault\Enums;

enum RenderMode: string
{
    case SAFE = 'safe';
    case RICH = 'rich';
    case HTML_SANITIZED = 'html_sanitized';

    public static function values(): array
    {
        return array_map(
            static fn (self $case) => $case->value,
            self::cases()
        );
    }

    public function requiresSanitization(): bool
    {
        return $this === self::HTML_SANITIZED;
    }
}
