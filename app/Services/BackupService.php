<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\SheetsRepository;
use RuntimeException;

/**
 * Cadangan seluruh sheet ke berkas CSV (read-only terhadap Google Sheets).
 * Hasil: <dir>/<YYYYmmdd-HHMMSS>/<NamaSheet>.csv + manifest.json (+ .zip bila ekstensi zip ada).
 * Berkas berisi data pelanggan dan hash kata sandi: folder dibuat izin 0700, berkas 0600.
 */
class BackupService
{
    public function __construct(private SheetsRepository $sheets, private string $baseDir)
    {
    }

    /**
     * @return array{path:string,zip:?string,sheets:array<string,int>,removed:int}
     * @throws RuntimeException bila gagal; cadangan yang tidak lengkap dihapus.
     */
    public function run(int $keep = 14): array
    {
        if ($keep < 1) {
            throw new RuntimeException('Jumlah cadangan yang disimpan minimal 1.');
        }
        if (!is_dir($this->baseDir) && !mkdir($this->baseDir, 0700, true) && !is_dir($this->baseDir)) {
            throw new RuntimeException('Folder cadangan tidak bisa dibuat: ' . $this->baseDir);
        }

        $stamp = date('Ymd-His');
        $dir = rtrim($this->baseDir, '/') . '/' . $stamp;
        if (is_dir($dir)) {
            throw new RuntimeException("Cadangan $stamp sudah ada. Tunggu satu detik lalu ulangi.");
        }
        mkdir($dir, 0700);

        try {
            $info = $this->sheets->getSpreadsheetInfo();
            $counts = [];
            foreach ($info['sheets'] as $name) {
                if (str_starts_with($name, '_')) {
                    continue; // lembar uji koneksi
                }
                $data = $this->sheets->getSheetData($name);
                $file = $dir . '/' . $this->safeName($name) . '.csv';
                $fh = fopen($file, 'wb');
                if ($fh === false) {
                    throw new RuntimeException("Tidak bisa menulis $file");
                }
                foreach ($data as $row) {
                    fputcsv($fh, array_map(fn ($v) => (string) $v, $row), ',', '"', '\\');
                }
                fclose($fh);
                chmod($file, 0600);
                $counts[$name] = max(0, count($data) - 1);
            }
            if ($counts === []) {
                throw new RuntimeException('Tidak ada sheet yang terbaca.');
            }
            $manifest = ['created_at' => date('c'), 'spreadsheet' => $info['title'], 'rows' => $counts];
            file_put_contents($dir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            chmod($dir . '/manifest.json', 0600);
        } catch (\Throwable $e) {
            $this->removeDir($dir); // jangan tinggalkan cadangan setengah jadi
            throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
        }

        $zip = null;
        if (class_exists(\ZipArchive::class)) {
            $zipPath = $dir . '.zip';
            $z = new \ZipArchive();
            if ($z->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                foreach (glob($dir . '/*') ?: [] as $f) {
                    $z->addFile($f, $stamp . '/' . basename($f));
                }
                $z->close();
                chmod($zipPath, 0600);
                $zip = $zipPath;
            }
        }

        return ['path' => $dir, 'zip' => $zip, 'sheets' => $counts, 'removed' => $this->prune($keep)];
    }

    /** Hapus cadangan terlama; yang disimpan = $keep terbaru. @return int jumlah dihapus */
    private function prune(int $keep): int
    {
        $dirs = array_filter(glob(rtrim($this->baseDir, '/') . '/*', GLOB_ONLYDIR) ?: [], fn ($d) => (bool) preg_match('/\/\d{8}-\d{6}$/', $d));
        sort($dirs);
        $remove = array_slice($dirs, 0, max(0, count($dirs) - $keep));
        foreach ($remove as $d) {
            $this->removeDir($d);
            @unlink($d . '.zip');
        }
        return count($remove);
    }

    private function safeName(string $name): string
    {
        return preg_replace('/[^A-Za-z0-9_-]/', '_', $name) ?: 'sheet';
    }

    private function removeDir(string $dir): void
    {
        foreach (glob($dir . '/*') ?: [] as $f) {
            is_dir($f) ? $this->removeDir($f) : @unlink($f);
        }
        @rmdir($dir);
    }
}
