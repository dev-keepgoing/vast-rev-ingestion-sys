<?php

namespace App\Models;

use App\Enums\ReconciliationStatus;
use Illuminate\Database\Eloquent\Model;

class ReconciliationResult extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'location_id',
        'report_date',
        'expected_net_revenue',
        'actual_net_revenue',
        'variance',
        'status',
        'reconciled_at',
    ];

    protected $casts = [
        'expected_net_revenue' => 'decimal:2',
        'actual_net_revenue'   => 'decimal:2',
        'variance'             => 'decimal:2',
        'report_date'          => 'date',
        'status'               => ReconciliationStatus::class,
        'reconciled_at'        => 'datetime',
    ];
}
