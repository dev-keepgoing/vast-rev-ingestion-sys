<?php

namespace App\Models;

use App\Enums\RowOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatchRow extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'batch_id',
        'row_number',
        'raw_payload',
        'row_hash',
        'status',
        'outcome',
        'error_message',
        'created_at',
    ];

    protected $casts = [
        'raw_payload' => 'array',
        'outcome'     => RowOutcome::class,
        'created_at'  => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'batch_id');
    }
}
