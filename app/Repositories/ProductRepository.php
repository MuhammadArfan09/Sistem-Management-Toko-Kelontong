<?php

declare(strict_types=1);

namespace App\Repositories;

class ProductRepository
{
    private const SHEET = 'Products';

    public function __construct(private SheetsRepository $sheets)
    {
    }

    /** @return array<int,array<string,string>> */
    public function all(): array
    {
        return array_values(array_filter(
            $this->sheets->getSheetRows(self::SHEET),
            fn ($r) => ($r['product_id'] ?? '') !== ''
        ));
    }

    public function find(string $id): ?array
    {
        return $this->sheets->findRowById(self::SHEET, 'product_id', $id);
    }

    public function create(array $data): void
    {
        $this->sheets->appendSheetRow(self::SHEET, $data);
    }

    public function update(int $rowNumber, array $data): void
    {
        $this->sheets->updateSheetRow(self::SHEET, $rowNumber, $data);
    }

    /** Ubah banyak produk dalam satu panggilan API. @param array<int,array<string,mixed>> $updates [baris => [kolom => nilai]] */
    public function updateMany(array $updates): void
    {
        $this->sheets->updateSheetRows(self::SHEET, $updates);
    }
}
