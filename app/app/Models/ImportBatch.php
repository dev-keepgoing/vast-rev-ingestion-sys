<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = [
        'source_file_hash',
        'status',
        'total_rows',
        'processed_rows',
        'error_count',
    ];

    protected $casts = [
        'status' => BatchStatus::class,
    ];

    public function rows(): HasMany
    {
        return $this->hasMany(ImportBatchRow::class, 'batch_id');
    }

    public function revenueRecords(): HasMany
    {
        return $this->hasMany(RevenueRecord::class, 'import_batch_id');
    }
}
