<?php

namespace App\Modules\Save\Models;

use app\Modules\Auth\Models\User;
use App\Modules\Save\Enums\SourceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SavedItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'source_type',
        'source_id',
        'title',
        'summary',
        'url',
        'content_hash',
        'analysis_status',
    ];

    protected $casts = [
        'source_type' => SourceType::class,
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
