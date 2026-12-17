<?php

declare(strict_types=1);

namespace App\Repositories;

class CategoryRepository
{
    private const SHEET = 'Categories';

    public function __construct(private SheetsRepository $sheets)
    {
    }

    /** @return array<int,array<string,string>> */
    public function all(): array
    {
        return array_values(array_filter(
            $this->sheets->getSheetRows(self::SHEET),
            fn ($r) => ($r['category_id'] ?? '') !== ''
        ));
    }

    public function find(string $id): ?array
    {
        return $this->sheets->findRowById(self::SHEET, 'category_id', $id);
    }

    public function create(array $data): void
    {
        $this->sheets->appendSheetRow(self::SHEET, $data);
    }

    public function update(int $rowNumber, array $data): void
    {
        $this->sheets->updateSheetRow(self::SHEET, $rowNumber, $data);
    }
}
