<?php

namespace App\Modules\Vault\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Vault\Enums\ContentType;
use App\Modules\Vault\Enums\RenderMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Text extends Model
{
    use HasFactory;

    protected $table = 'texts';

    protected static function newFactory(): \Database\Factories\TextFactory
    {
        return \Database\Factories\TextFactory::new();
    }

    protected $fillable = [
        'user_id',
        'content',
        'type',
        'size',
        'render_mode',
    ];

    protected $casts = [
        'type' => ContentType::class,
        'render_mode' => RenderMode::class,
        'size' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function savedItem(): MorphOne
    {
        return $this->morphOne(
            SavedItem::class,
            'source',
            'source_type',
            'source_id'
        );
    }

    protected static function booted(): void
    {
        static::saving(function (self $text) {
            if ($text->content !== null) {
                $text->size = mb_strlen($text->content, '8bit');
            }
        });
    }
}
