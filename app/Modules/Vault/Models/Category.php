<?php

namespace App\Modules\Vault\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'name_original',
        'slug',
        'language_original',
        'user_id',
    ];
}
