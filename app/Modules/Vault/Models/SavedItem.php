<?php

namespace App\Modules\Vault\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Vault\Enums\AnalysisStatus;
use App\Modules\Vault\Enums\SourceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SavedItem extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): \Database\Factories\SavedItemFactory
    {
        return \Database\Factories\SavedItemFactory::new();
    }

    protected $fillable = [
        'user_id',
        'source_type',
        'source_id',
        'title',
        'title_original',
        'summary',
        'summary_original',
        'user_description',
        'user_keywords',
        'url',
        'language_original',
        'content_hash',
        'analysis_status',
        'analyzed_at',
        'analysis_payload',
        'embedding',
        'index_status',
        'indexed_at',
        'index_error',
    ];

    protected array $dates = [
        'analyzed_at',
        'indexed_at',
    ];

    protected $casts = [
        'source_type'      => SourceType::class,
        'analysis_status'  => AnalysisStatus::class,
        'analysis_payload' => 'array',
        'user_keywords'    => 'array',
        'embedding'        => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo(
            name: 'source',
            type: 'source_type',
            id: 'source_id'
        );
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'saved_items_tags', 'saved_item_id', 'tag_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'saved_items_categories', 'saved_item_id', 'category_id');
    }
}
