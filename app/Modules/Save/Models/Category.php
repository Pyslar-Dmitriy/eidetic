<?php

namespace App\Modules\Save\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'user_id',
    ];
}
