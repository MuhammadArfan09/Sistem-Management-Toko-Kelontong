<?php

declare(strict_types=1);

/**
 * Uji koneksi dari terminal:  php scripts/test_sheets.php
 */

use App\Repositories\SheetsRepository;

require dirname(__DIR__) . '/bootstrap/app.php';

try {
    $repo = new SheetsRepository();

    echo "1) Membaca info spreadsheet...\n";
    $info = $repo->getSpreadsheetInfo();
    echo "   Judul : {$info['title']}\n";
    echo '   Sheet : ' . ($info['sheets'] ? implode(', ', $info['sheets']) : '(kosong)') . "\n\n";

    echo "2) Uji tulis ke sheet _KoneksiTest...\n";
    $repo->ensureSheet('_KoneksiTest');
    $repo->ensureHeaders('_KoneksiTest', ['id', 'pesan', 'waktu']);
    $id = bin2hex(random_bytes(4));
    $repo->appendSheetRow('_KoneksiTest', ['id' => $id, 'pesan' => 'Tes dari CLI', 'waktu' => date('Y-m-d H:i:s')]);

    $row = $repo->findRowById('_KoneksiTest', 'id', $id);
    echo $row ? "   OK, baris ditemukan di baris sheet ke-{$row['_row']}.\n" : "   GAGAL: data tidak terbaca.\n";

    echo "\nSemua pengujian selesai.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "\nGAGAL: " . $e->getMessage() . "\n");
    exit(1);
}
