<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\IdGenerator;
use App\Repositories\SheetsRepository;
use Throwable;

/**
 * Mencatat jejak perubahan penting ke sheet `Audit_Logs`.
 * Sheet dibuat otomatis saat pertama dipakai (tidak menimpa data yang ada).
 */
class AuditLogger
{
    public const SHEET = 'Audit_Logs';
    public const HEADERS = [
        'log_id', 'user_id', 'action', 'entity_type', 'entity_id',
        'old_value', 'new_value', 'notes', 'created_at',
    ];

    private static bool $ready = false;

    public function __construct(private SheetsRepository $sheets)
    {
    }

    public function log(
        string $userId,
        string $action,
        string $entityType,
        string $entityId,
        ?array $old = null,
        ?array $new = null,
        string $notes = ''
    ): void {
        try {
            if (!self::$ready) {
                $this->sheets->ensureSheet(self::SHEET);
                $this->sheets->ensureHeaders(self::SHEET, self::HEADERS);
                self::$ready = true;
            }
            $this->sheets->appendSheetRow(self::SHEET, [
                'log_id'      => IdGenerator::make('LOG'),
                'user_id'     => $userId,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'old_value'   => $old === null ? '' : json_encode($old, JSON_UNESCAPED_UNICODE),
                'new_value'   => $new === null ? '' : json_encode($new, JSON_UNESCAPED_UNICODE),
                'notes'       => $notes,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            // Perubahan utama sudah tersimpan; kegagalan audit dicatat ke log server.
            error_log('Audit gagal (' . $action . '): ' . $e->getMessage());
        }
    }
}
