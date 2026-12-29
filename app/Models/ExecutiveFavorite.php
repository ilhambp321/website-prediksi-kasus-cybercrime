<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExecutiveFavorite extends Model
{
    protected $guarded = [];

    protected $casts = [
        'filter_json' => 'array',
    ];
}
