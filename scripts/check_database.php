    <?php

declare(strict_types=1);

/**
 * Memeriksa struktur spreadsheet terhadap rancangan. Hanya membaca, tidak mengubah data.
 * Jalankan:  php scripts/check_database.php
 */

use App\Repositories\SheetsRepository;

require dirname(__DIR__) . '/bootstrap/app.php';

$schema = require dirname(__DIR__) . '/app/Config/schema.php';
$problems = 0;

try {
    $repo = new SheetsRepository();
    $existing = $repo->getSpreadsheetInfo()['sheets'];
    $present = array_values(array_intersect(array_keys($schema), $existing));
    $data = $present ? $repo->batchGetSheets($present) : [];

    foreach ($schema as $sheet => $expected) {
        if (!in_array($sheet, $existing, true)) {
            echo "[GAGAL] {$sheet}: sheet tidak ditemukan\n";
            $problems++;
            continue;
        }

        $actual = array_map(fn ($v) => trim((string) $v), $data[$sheet][0] ?? []);

        if ($actual === $expected) {
            $rows = max(0, count($data[$sheet] ?? []) - 1);
            echo "[OK]    {$sheet} (" . count($expected) . " kolom, {$rows} baris data)\n";
            continue;
        }

        $problems++;
        echo "[GAGAL] {$sheet}: header tidak sesuai\n";
        if ($missing = array_diff($expected, $actual)) {
            echo '          kurang  : ' . implode(', ', $missing) . "\n";
        }
        if ($extra = array_diff($actual, $expected)) {
            echo '          berlebih: ' . implode(', ', $extra) . "\n";
        }
        if (!$missing && !$extra) {
            echo "          urutan kolom berbeda dari rancangan\n";
        }
    }

    $unknown = array_diff($existing, array_keys($schema));
    if ($unknown) {
        echo "\nSheet lain (diabaikan): " . implode(', ', $unknown) . "\n";
    }

    echo $problems === 0
        ? "\nStruktur database sesuai rancangan.\n"
        : "\n{$problems} masalah ditemukan. Perbaiki header/sheet di Google Sheets lalu jalankan lagi.\n";
    exit($problems === 0 ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, "\nGAGAL: " . $e->getMessage() . "\n");
    exit(1);
}
