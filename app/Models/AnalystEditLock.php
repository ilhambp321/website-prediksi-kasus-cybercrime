<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalystEditLock extends Model
{
    protected $guarded = [];

    protected $casts = [
        'terkunci' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function isExpired(): bool
    {
        return $this->terkunci && $this->expires_at && $this->expires_at->isPast();
    }
}
