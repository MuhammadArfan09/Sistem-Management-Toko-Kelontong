<?php

declare(strict_types=1);

namespace App\Repositories;

class StockMovementRepository
{
    private const SHEET = 'Stock_Movements';

    public function __construct(private SheetsRepository $sheets)
    {
    }

    /** @return array<int,array<string,string>> */
    public function all(): array
    {
        return array_values(array_filter(
            $this->sheets->getSheetRows(self::SHEET),
            fn ($r) => ($r['movement_id'] ?? '') !== ''
        ));
    }

    public function append(array $data): void
    {
        $this->sheets->appendSheetRow(self::SHEET, $data);
    }

    public function appendMany(array $rows): void
    {
        $this->sheets->appendSheetRows(self::SHEET, $rows);
    }
}
