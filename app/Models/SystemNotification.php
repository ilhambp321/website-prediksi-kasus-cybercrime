<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemNotification extends Model
{
    protected $guarded = [];
    protected $casts = ['waktu' => 'datetime', 'dibaca' => 'boolean'];

    public function scopeForRole($query, string $role, ?int $userId = null)
    {
        return $query->where(function ($q) use ($role, $userId) {
            $q->whereIn('target_role', [$role, 'Semua', 'All'])
              ->orWhereNull('target_role');
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
        });
    }
}
