<?php

namespace App\Repositories;

use App\Enums\BatchStatus;
use App\Enums\RowOutcome;
use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Repositories\Contracts\ImportBatchRepositoryInterface;

class ImportBatchRepository implements ImportBatchRepositoryInterface
{
    public function create(string $sourceFileHash, int $totalRows): ImportBatch
    {
        return ImportBatch::create([
            'source_file_hash' => $sourceFileHash,
            'status'           => BatchStatus::Processing,
            'total_rows'       => $totalRows,
            'processed_rows'   => 0,
            'error_count'      => 0,
        ]);
    }

    public function updateStatus(ImportBatch $batch, BatchStatus $status, int $processedRows, int $errorCount): void
    {
        $batch->update([
            'status'         => $status,
            'processed_rows' => $processedRows,
            'error_count'    => $errorCount,
        ]);
    }

    public function recordRow(
        ImportBatch $batch,
        int $rowNumber,
        array $rawPayload,
        string $rowHash,
        string $status,
        ?RowOutcome $outcome = null,
        ?string $errorMessage = null,
    ): void {
        ImportBatchRow::create([
            'batch_id'      => $batch->id,
            'row_number'    => $rowNumber,
            'raw_payload'   => $rawPayload,
            'row_hash'      => $rowHash,
            'status'        => $status,
            'outcome'       => $outcome,
            'error_message' => $errorMessage,
            'created_at'    => now(),
        ]);
    }
}
