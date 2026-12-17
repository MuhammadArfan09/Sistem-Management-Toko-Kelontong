<?php

declare(strict_types=1);

namespace App\Repositories;

class ReceivableRepository
{
    private const SHEET = 'Receivables';

    public function __construct(private SheetsRepository $sheets)
    {
    }

    /** @return array<int,array<string,string>> */
    public function all(): array
    {
        return array_values(array_filter(
            $this->sheets->getSheetRows(self::SHEET),
            fn ($r) => ($r['receivable_id'] ?? '') !== ''
        ));
    }

    public function find(string $id): ?array
    {
        return $this->sheets->findRowById(self::SHEET, 'receivable_id', $id);
    }

    public function findBySale(string $saleId): ?array
    {
        return $this->sheets->findRowById(self::SHEET, 'sale_id', $saleId);
    }

    public function append(array $row): void
    {
        $this->sheets->appendSheetRow(self::SHEET, $row);
    }

    public function update(int $rowNumber, array $data): void
    {
        $this->sheets->updateSheetRow(self::SHEET, $rowNumber, $data);
    }
}
