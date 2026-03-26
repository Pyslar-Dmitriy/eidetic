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

/**
 * @property-read User $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Category> $categories
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Tag> $tags
 * @property string $title
 * @property string $title_original
 * @property string $summary
 * @property string $summary_original
 * @property string $url
 * @property string $language_original
 * @property string $content_hash
 * @property AnalysisStatus $analysis_status
 * @property array $analysis_payload
 * @property array $embedding
 * @property string $index_status
 * @property string $index_error
 * @property \Illuminate\Support\Carbon $analyzed_at
 * @property \Illuminate\Support\Carbon $indexed_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon $deleted_at
 * @property string $user_description
 * @property string $user_description_en
 * @property array $user_keywords
 * @property array $user_keywords_en
 */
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
        'user_description_en',
        'user_keywords',
        'user_keywords_en',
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
        'user_keywords_en' => 'array',
        'embedding'        => 'array',
        'analyzed_at'      => 'datetime',
        'indexed_at'       => 'datetime',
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
