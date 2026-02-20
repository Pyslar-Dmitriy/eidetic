<?php

namespace App\Modules\Vault\Enums;

enum ContentType: string
{
    case AUTO  = 'auto';
    case PLAIN = 'plain';
    case RICH  = 'rich';
    case CODE  = 'code';
    case HTML  = 'html';
    case JSON  = 'json';
    case XML   = 'xml';

    public static function values(): array
    {
        return array_map(
            static fn (self $case) => $case->value,
            self::cases()
        );
    }
}
