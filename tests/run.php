<?php

declare(strict_types=1);

/**
 * Menjalankan semua tes otomatis (tanpa Google Sheets, tanpa internet).
 * Pakai:  composer test      atau      php tests/run.php
 * Kode keluar 0 = semua lulus.
 */

if (PHP_SAPI !== 'cli') {
    exit('Hanya untuk terminal.');
}

$files = glob(__DIR__ . '/*_test.php') ?: [];
sort($files);
$totalOk = $totalFail = 0;
$failedFiles = [];

foreach ($files as $f) {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($f) . ' 2>&1';
    exec($cmd, $out, $code);
    $text = implode("\n", $out);
    $out = [];
    $ok = preg_match('/(\d+) lulus, (\d+) gagal/', $text, $m) ? [(int) $m[1], (int) $m[2]] : [0, 1];
    $totalOk += $ok[0];
    $totalFail += $ok[1];
    $bad = $code !== 0 || $ok[1] > 0 || !isset($m[0]);
    printf("%s %-42s %d lulus, %d gagal\n", $bad ? '[GAGAL]' : '[OK]   ', basename($f), $ok[0], $ok[1]);
    if ($bad) {
        $failedFiles[] = basename($f);
        // tampilkan hanya baris yang gagal / galat PHP
        foreach (explode("\n", $text) as $line) {
            if (str_starts_with($line, 'FAIL') || stripos($line, 'error') !== false || stripos($line, 'exception') !== false) {
                echo '    ' . $line . "\n";
            }
        }
    }
}

echo "\nTotal: $totalOk lulus, $totalFail gagal dalam " . count($files) . " berkas.\n";
exit($failedFiles ? 1 : 0);
