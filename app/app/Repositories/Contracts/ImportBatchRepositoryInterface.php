<?php

namespace App\Repositories\Contracts;

use App\Enums\BatchStatus;
use App\Enums\RowOutcome;
use App\Models\ImportBatch;

interface ImportBatchRepositoryInterface
{
    public function create(string $sourceFileHash, int $totalRows): ImportBatch;

    public function updateStatus(ImportBatch $batch, BatchStatus $status, int $processedRows, int $errorCount): void;

    public function recordRow(
        ImportBatch $batch,
        int $rowNumber,
        array $rawPayload,
        string $rowHash,
        string $status,
        ?RowOutcome $outcome = null,
        ?string $errorMessage = null,
    ): void;
}
