<?php

namespace App\Modules\Vault\Models;

use App\Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    use HasFactory;

    protected static function newFactory(): \Database\Factories\TagFactory
    {
        return \Database\Factories\TagFactory::new();
    }
    protected $fillable = [
        'name',
        'name_original',
        'slug',
        'language_original',
        'user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function savedItems(): BelongsToMany
    {
        return $this->belongsToMany(SavedItem::class, 'saved_item_tag');
    }
}
