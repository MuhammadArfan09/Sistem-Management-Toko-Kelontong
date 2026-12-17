<?php

declare(strict_types=1);

/**
 * Cadangan seluruh data (Google Sheets -> CSV) ke storage/backups/.
 *
 * Pakai:   php scripts/backup_sheets.php [--keep=14]
 * Jadwal:  lihat docs/PANDUAN_UJI_DAN_CADANGAN.md (cron / jadwal harian)
 *
 * Skrip ini hanya MEMBACA Google Sheets. Kode keluar 0 = sukses, 1 = gagal.
 */

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Repositories\SheetsRepository;
use App\Services\BackupService;

if (PHP_SAPI !== 'cli') {
    exit('Skrip ini hanya untuk terminal.');
}

$keep = 14;
foreach ($argv as $a) {
    if (preg_match('/^--keep=(\d+)$/', $a, $m)) {
        $keep = (int) $m[1];
    }
}

try {
    $r = (new BackupService(new SheetsRepository(), dirname(__DIR__) . '/storage/backups'))->run($keep);
} catch (Throwable $e) {
    fwrite(STDERR, '[GAGAL] ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo '[OK] Cadangan: ' . $r['path'] . PHP_EOL;
foreach ($r['sheets'] as $name => $n) {
    printf("  %-18s %d baris\n", $name, $n);
}
if ($r['zip']) {
    echo 'ZIP: ' . $r['zip'] . PHP_EOL;
}
echo 'Cadangan lama dihapus: ' . $r['removed'] . " (disimpan terbaru: $keep)" . PHP_EOL;
echo 'Salin folder/ZIP ini ke tempat lain (flashdisk / Google Drive) agar aman bila komputer rusak.' . PHP_EOL;
