<?php

namespace App\Modules\Save\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'user_id',
    ];

    public function savedItems(): BelongsToMany
    {
        return $this->belongsToMany(SavedItem::class, 'saved_item_tag');
    }
}
