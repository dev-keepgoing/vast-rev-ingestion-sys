<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevenueRecord extends Model
{
    protected $fillable = [
        'location_id',
        'machine_id',
        'report_date',
        'cash_in',
        'voucher_in',
        'voucher_out',
        'net_revenue',
        'import_hash',
        'import_batch_id',
    ];

    protected $casts = [
        'cash_in'     => 'decimal:2',
        'voucher_in'  => 'decimal:2',
        'voucher_out' => 'decimal:2',
        'net_revenue' => 'decimal:2',
        'report_date' => 'date',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id', 'location_id');
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
