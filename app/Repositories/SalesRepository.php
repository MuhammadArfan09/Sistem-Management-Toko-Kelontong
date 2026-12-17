<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Akses sheet Sales, Sale_Items, dan Sale_Payments.
 */
class SalesRepository
{
    public function __construct(private SheetsRepository $sheets)
    {
    }

    /** @return array<int,array<string,string>> */
    public function allSales(): array
    {
        return array_values(array_filter(
            $this->sheets->getSheetRows('Sales'),
            fn ($r) => ($r['sale_id'] ?? '') !== ''
        ));
    }

    public function findSale(string $saleId): ?array
    {
        return $this->sheets->findRowById('Sales', 'sale_id', $saleId);
    }

    /** @return array<int,array<string,string>> */
    public function items(?string $saleId = null): array
    {
        return $this->filterBySale($this->sheets->getSheetRows('Sale_Items'), 'sale_item_id', $saleId);
    }

    /** @return array<int,array<string,string>> */
    public function payments(?string $saleId = null): array
    {
        return $this->filterBySale($this->sheets->getSheetRows('Sale_Payments'), 'payment_id', $saleId);
    }

    public function appendItems(array $rows): void
    {
        $this->sheets->appendSheetRows('Sale_Items', $rows);
    }

    public function appendPayment(array $row): void
    {
        $this->sheets->appendSheetRow('Sale_Payments', $row);
    }

    public function appendSale(array $row): void
    {
        $this->sheets->appendSheetRow('Sales', $row);
    }

    private function filterBySale(array $rows, string $idColumn, ?string $saleId): array
    {
        return array_values(array_filter(
            $rows,
            fn ($r) => ($r[$idColumn] ?? '') !== '' && ($saleId === null || $r['sale_id'] === $saleId)
        ));
    }
}
