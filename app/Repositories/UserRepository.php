<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Akses data sheet `Users`. Hanya bicara ke SheetsRepository.
 */
class UserRepository
{
    private const SHEET = 'Users';

    public function __construct(private SheetsRepository $sheets)
    {
    }

    public static function isActive(array $row): bool
    {
        return in_array(strtoupper(trim($row['is_active'] ?? '')), ['TRUE', '1', 'YA'], true);
    }

    /** @return array<int,array<string,string>> */
    public function all(): array
    {
        return array_values(array_filter(
            $this->sheets->getSheetRows(self::SHEET),
            fn ($r) => ($r['user_id'] ?? '') !== ''
        ));
    }

    public function findByUsername(string $username): ?array
    {
        $needle = strtolower(trim($username));
        foreach ($this->sheets->getSheetRows(self::SHEET) as $row) {
            if (strtolower(trim($row['username'])) === $needle && $needle !== '') {
                return $row;
            }
        }
        return null;
    }

    public function findById(string $userId): ?array
    {
        return $this->sheets->findRowById(self::SHEET, 'user_id', $userId);
    }

    /** Ada owner aktif? Dipakai untuk membatasi pembuatan owner pertama. */
    public function hasActiveOwner(): bool
    {
        foreach ($this->sheets->getSheetRows(self::SHEET) as $row) {
            if (($row['role'] ?? '') === 'owner' && self::isActive($row)) {
                return true;
            }
        }
        return false;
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
