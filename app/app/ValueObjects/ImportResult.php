<?php

namespace App\ValueObjects;

class ImportResult
{
    private int $imported = 0;
    private int $updated = 0;
    private int $skipped = 0;
    /** @var array<int, array{record: array, reason: array|string}> */
    private array $errors = [];

    public function incrementImported(): void
    {
        $this->imported++;
    }

    public function incrementUpdated(): void
    {
        $this->updated++;
    }

    public function incrementSkipped(): void
    {
        $this->skipped++;
    }

    public function addError(array $record, array|string $reason): void
    {
        $this->errors[] = ['record' => $record, 'reason' => $reason];
    }

    public function toArray(): array
    {
        return [
            'imported' => $this->imported,
            'updated'  => $this->updated,
            'skipped'  => $this->skipped,
            'errors'   => $this->errors,
        ];
    }

    public function errorCount(): int
    {
        return count($this->errors);
    }

    public function processedCount(): int
    {
        return $this->imported + $this->updated + $this->skipped;
    }
}
