<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $fillable = [
        'location_id',
        'location_name',
    ];

    public function revenueRecords(): HasMany
    {
        return $this->hasMany(RevenueRecord::class, 'location_id', 'location_id');
    }
}
