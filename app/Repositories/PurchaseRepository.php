<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Akses sheet Purchases dan Purchase_Items.
 */
class PurchaseRepository
{
    public function __construct(private SheetsRepository $sheets)
    {
    }

    /** @return array<int,array<string,string>> */
    public function all(): array
    {
        return array_values(array_filter(
            $this->sheets->getSheetRows('Purchases'),
            fn ($r) => ($r['purchase_id'] ?? '') !== ''
        ));
    }

    public function find(string $id): ?array
    {
        return $this->sheets->findRowById('Purchases', 'purchase_id', $id);
    }

    /** @return array<int,array<string,string>> */
    public function items(string $purchaseId): array
    {
        return array_values(array_filter(
            $this->sheets->getSheetRows('Purchase_Items'),
            fn ($r) => ($r['purchase_item_id'] ?? '') !== '' && $r['purchase_id'] === $purchaseId
        ));
    }

    public function appendItems(array $rows): void
    {
        $this->sheets->appendSheetRows('Purchase_Items', $rows);
    }

    public function append(array $row): void
    {
        $this->sheets->appendSheetRow('Purchases', $row);
    }
}
