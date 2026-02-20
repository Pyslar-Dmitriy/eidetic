<?php

namespace App\Modules\Vault\Enums;

enum SourceType: string
{
    case TEXT = 'text';
    case IMAGE = 'image';
    case VIDEO = 'video';
    case WEBPAGE = 'webpage';
    case INSTAGRAM_POST = 'instagram_post';
    case INSTAGRAM_REEL = 'instagram_reel';

    public static function values(): array
    {
        return array_map(
            static fn (self $case) => $case->value,
            self::cases()
        );
    }
}
