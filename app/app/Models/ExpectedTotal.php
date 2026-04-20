<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpectedTotal extends Model
{
    protected $fillable = [
        'location_id',
        'report_date',
        'expected_net_revenue',
    ];

    protected $casts = [
        'expected_net_revenue' => 'decimal:2',
        'report_date'          => 'date',
    ];
}
