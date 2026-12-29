<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduledTask extends Model
{
    protected $guarded = [];

    public function getCronAttribute($value)
    {
        return $value ?? ($this->attributes['jadwal'] ?? '-');
    }

    public function getEksekusiBerikutnyaAttribute($value)
    {
        return $value ?? ($this->attributes['terakhir'] ?? '-');
    }
}
