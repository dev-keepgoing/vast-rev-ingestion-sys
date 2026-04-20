<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\RowOutcome;
use App\Repositories\Contracts\ImportBatchRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\RevenueRecordRepositoryInterface;
use App\ValueObjects\ImportResult;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class RevenueImportService
{
    public function __construct(
        private readonly LocationRepositoryInterface $locationRepository,
        private readonly ImportBatchRepositoryInterface $batchRepository,
        private readonly RevenueRecordRepositoryInterface $revenueRepository,
    ) {}

    public function import(array $records): ImportResult
    {
        $result = new ImportResult();

        $sourceFileHash = hash('sha256', json_encode($records));
        $batch = $this->batchRepository->create($sourceFileHash, count($records));

        foreach ($records as $rowNumber => $record) {
            $this->processRecord($batch, $rowNumber + 1, $record, $result);
        }

        $finalStatus = match (true) {
            $result->errorCount() === 0                                 => BatchStatus::Completed,
            $result->errorCount() > 0 && $result->processedCount() > 0 => BatchStatus::PartiallyFailed,
            default                                                      => BatchStatus::Failed,
        };

        $this->batchRepository->updateStatus(
            $batch,
            $finalStatus,
            $result->processedCount(),
            $result->errorCount(),
        );

        return $result;
    }

    private function processRecord(
        \App\Models\ImportBatch $batch,
        int $rowNumber,
        mixed $record,
        ImportResult $result,
    ): void {
        if (! is_array($record)) {
            $result->addError((array) $record, 'Record must be an object.');
            return;
        }

        $validator = Validator::make($record, $this->validationRules(), $this->validationMessages());

        if ($validator->fails()) {
            $result->addError($record, $validator->errors()->toArray());
            $this->batchRepository->recordRow($batch, $rowNumber, $record, '', 'failed', null, json_encode($validator->errors()->toArray()));
            return;
        }

        $validated = $validator->validated();

        if (! $this->locationRepository->exists($validated['location_id'])) {
            $reason = ['location_id' => ["Location '{$validated['location_id']}' does not exist."]];
            $result->addError($validated, $reason);
            $this->batchRepository->recordRow($batch, $rowNumber, $validated, '', 'failed', null, json_encode($reason));
            return;
        }

        $rowHash = $this->computeHash($validated);

        try {
            DB::transaction(function () use ($batch, $rowNumber, $validated, $rowHash, $result) {
                $existing = $this->revenueRepository->findByNaturalKey(
                    $validated['location_id'],
                    $validated['machine_id'],
                    $validated['report_date'],
                );

                if ($existing === null) {
                    $this->revenueRepository->insert([
                        'location_id'     => $validated['location_id'],
                        'machine_id'      => $validated['machine_id'],
                        'report_date'     => $validated['report_date'],
                        'cash_in'         => $validated['cash_in'],
                        'voucher_in'      => $validated['voucher_in'],
                        'voucher_out'     => $validated['voucher_out'],
                        'net_revenue'     => $validated['net_revenue'],
                        'import_hash'     => $rowHash,
                        'import_batch_id' => $batch->id,
                    ]);
                    $result->incrementImported();
                    $outcome = RowOutcome::Imported;
                } elseif ($existing->import_hash === $rowHash) {
                    $result->incrementSkipped();
                    $outcome = RowOutcome::Skipped;
                } else {
                    $this->revenueRepository->update($existing, [
                        'cash_in'         => $validated['cash_in'],
                        'voucher_in'      => $validated['voucher_in'],
                        'voucher_out'     => $validated['voucher_out'],
                        'net_revenue'     => $validated['net_revenue'],
                        'import_hash'     => $rowHash,
                        'import_batch_id' => $batch->id,
                    ]);
                    $result->incrementUpdated();
                    $outcome = RowOutcome::Updated;
                }

                $this->batchRepository->recordRow($batch, $rowNumber, $validated, $rowHash, 'processed', $outcome);
            });
        } catch (UniqueConstraintViolationException $e) {
            $result->incrementSkipped();
            $this->batchRepository->recordRow($batch, $rowNumber, $validated, $rowHash, 'processed', RowOutcome::Skipped);
            return;
        } catch (QueryException $e) {
            Log::error('Revenue record import failed', [
                'location_id' => $validated['location_id'] ?? null,
                'machine_id'  => $validated['machine_id'] ?? null,
                'report_date' => $validated['report_date'] ?? null,
                'batch_id'    => $batch->id,
                'reason'      => $e->getMessage(),
            ]);
            $result->addError($validated, $e->getMessage());
            $this->batchRepository->recordRow($batch, $rowNumber, $validated, $rowHash, 'failed', null, $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Revenue record import failed', [
                'location_id' => $validated['location_id'] ?? null,
                'machine_id'  => $validated['machine_id'] ?? null,
                'report_date' => $validated['report_date'] ?? null,
                'batch_id'    => $batch->id,
                'reason'      => $e->getMessage(),
            ]);
            $result->addError($validated, $e->getMessage());
            $this->batchRepository->recordRow($batch, $rowNumber, $validated, $rowHash, 'failed', null, $e->getMessage());
        }
    }

    public function computeHash(array $record): string
    {
        return hash('sha256', implode('|', [
            $record['location_id'],
            $record['machine_id'],
            $record['report_date'],
            $record['cash_in'],
            $record['voucher_in'],
            $record['voucher_out'],
            $record['net_revenue'],
        ]));
    }

    private function validationRules(): array
    {
        return [
            'location_id'   => ['required', 'string', 'max:50'],
            'location_name' => ['required', 'string', 'max:255'],
            'machine_id'    => ['required', 'string', 'max:50'],
            'report_date'   => ['required', 'date_format:Y-m-d'],
            'cash_in'       => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'voucher_in'    => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'voucher_out'   => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'net_revenue'   => ['required', 'numeric', 'decimal:0,2'],
        ];
    }

    private function validationMessages(): array
    {
        return [
            'location_id.required'    => 'The location_id field is required.',
            'location_id.max'         => 'The location_id may not exceed 50 characters.',
            'location_name.required'  => 'The location_name field is required.',
            'location_name.max'       => 'The location_name may not exceed 255 characters.',
            'machine_id.required'     => 'The machine_id field is required.',
            'machine_id.max'          => 'The machine_id may not exceed 50 characters.',
            'report_date.required'    => 'The report_date field is required.',
            'report_date.date_format' => 'The report_date must be in Y-m-d format (e.g. 2026-03-01).',
            'cash_in.required'        => 'The cash_in field is required.',
            'cash_in.numeric'         => 'The cash_in must be a number.',
            'cash_in.min'             => 'The cash_in must be at least 0.',
            'cash_in.decimal'         => 'The cash_in must have no more than 2 decimal places.',
            'voucher_in.required'     => 'The voucher_in field is required.',
            'voucher_in.numeric'      => 'The voucher_in must be a number.',
            'voucher_in.min'          => 'The voucher_in must be at least 0.',
            'voucher_in.decimal'      => 'The voucher_in must have no more than 2 decimal places.',
            'voucher_out.required'    => 'The voucher_out field is required.',
            'voucher_out.numeric'     => 'The voucher_out must be a number.',
            'voucher_out.min'         => 'The voucher_out must be at least 0.',
            'voucher_out.decimal'     => 'The voucher_out must have no more than 2 decimal places.',
            'net_revenue.required'    => 'The net_revenue field is required.',
            'net_revenue.numeric'     => 'The net_revenue must be a number.',
            'net_revenue.decimal'     => 'The net_revenue must have no more than 2 decimal places.',
        ];
    }
}
