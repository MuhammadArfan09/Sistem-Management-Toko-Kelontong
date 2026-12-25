<?php

declare(strict_types=1);

namespace App\Repositories;

use Google\Client;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\Sheets;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\BatchUpdateValuesRequest;
use Google\Service\Sheets\ValueRange;
use RuntimeException;

/**
 * Satu-satunya pintu ke Google Sheets API.
 * Controller/Service tidak boleh memanggil Google API langsung.
 *
 * Konvensi: baris 1 setiap sheet = header (nama kolom).
 * Data dimulai dari baris 2. Nomor baris yang dipakai di sini = nomor baris
 * asli di Google Sheets (1-based).
 */
class SheetsRepository
{
    private Sheets $service;
    private string $spreadsheetId;

    public function __construct(?array $config = null)
    {
        $config ??= require dirname(__DIR__) . '/Config/sheets.php';

        if ($config['spreadsheet_id'] === '') {
            throw new RuntimeException('GOOGLE_SPREADSHEET_ID belum diisi di file .env');
        }
        $credentialsBase64 = $config['credentials_base64'] ?? '';

        if ($credentialsBase64 !== '') {
            $credentialsJson = base64_decode($credentialsBase64, true);
            $credentials = $credentialsJson !== false
                ? json_decode($credentialsJson, true)
                : null;

            if (!is_array($credentials)) {
                throw new RuntimeException('Kredensial Google Sheets tidak valid.');
            }
        } else {
            $credentialsPath = $config['credentials_path'] ?? '';

            if ($credentialsPath === '' || !is_file($credentialsPath)) {
                throw new RuntimeException(
                    'File kredensial tidak ditemukan. Periksa konfigurasi Google Sheets.'
                );
            }

            $credentials = $credentialsPath;
        }

        $client = new Client();
        $client->setApplicationName($config['application_name']);
        $client->setScopes($config['scopes']);
        $client->setAuthConfig($credentials);

        $this->service = new Sheets($client);
        $this->spreadsheetId = $config['spreadsheet_id'];
    }

    // ------------------------------------------------------------------
    // Info & struktur
    // ------------------------------------------------------------------

    /** @return array{title:string, sheets:string[]} */
    public function getSpreadsheetInfo(): array
    {
        return $this->call(function () {
            $ss = $this->service->spreadsheets->get($this->spreadsheetId, [
                'fields' => 'properties.title,sheets.properties.title',
            ]);
            $names = [];
            foreach ($ss->getSheets() as $sheet) {
                $names[] = $sheet->getProperties()->getTitle();
            }
            return ['title' => $ss->getProperties()->getTitle(), 'sheets' => $names];
        });
    }

    public function sheetExists(string $sheetName): bool
    {
        return in_array($sheetName, $this->getSpreadsheetInfo()['sheets'], true);
    }

    /** Membuat sheet baru jika belum ada. Tidak menyentuh sheet yang sudah ada. */
    public function ensureSheet(string $sheetName): bool
    {
        if ($this->sheetExists($sheetName)) {
            return false;
        }
        $this->call(function () use ($sheetName) {
            $request = new BatchUpdateSpreadsheetRequest([
                'requests' => [['addSheet' => ['properties' => ['title' => $sheetName]]]],
            ]);
            $this->service->spreadsheets->batchUpdate($this->spreadsheetId, $request);
        });
        return true;
    }

    // ------------------------------------------------------------------
    // Baca
    // ------------------------------------------------------------------

    /** Seluruh nilai mentah (termasuk header) sebagai array 2 dimensi. */
    public function getSheetData(string $sheetName): array
    {
        return $this->call(function () use ($sheetName) {
            $res = $this->service->spreadsheets_values->get(
                $this->spreadsheetId,
                $this->range($sheetName),
                ['valueRenderOption' => 'UNFORMATTED_VALUE']
            );
            return $res->getValues() ?? [];
        });
    }

    /**
     * Baris data sebagai array asosiatif berdasarkan header.
     * Setiap elemen memiliki kunci tambahan `_row` (nomor baris di sheet).
     *
     * @return array<int,array<string,string>>
     */
    public function getSheetRows(string $sheetName): array
    {
        $data = $this->getSheetData($sheetName);
        if (count($data) < 1) {
            return [];
        }

        $headers = array_map('strval', $data[0]);
        $rows = [];
        for ($i = 1, $n = count($data); $i < $n; $i++) {
            $assoc = [];
            foreach ($headers as $col => $header) {
                $assoc[$header] = isset($data[$i][$col]) ? $this->cellToString($data[$i][$col]) : '';
            }
            $assoc['_row'] = $i + 1;
            $rows[] = $assoc;
        }
        return $rows;
    }

    /** Baca beberapa sheet sekaligus (1 request API). @return array<string,array> */
    public function batchGetSheets(array $sheetNames): array
    {
        return $this->call(function () use ($sheetNames) {
            $ranges = array_map(fn ($s) => $this->range($s), $sheetNames);
            $res = $this->service->spreadsheets_values->batchGet($this->spreadsheetId, [
                'ranges'            => $ranges,
                'valueRenderOption' => 'UNFORMATTED_VALUE',
            ]);
            $out = [];
            foreach ($res->getValueRanges() as $i => $vr) {
                $out[$sheetNames[$i]] = $vr->getValues() ?? [];
            }
            return $out;
        });
    }

    /** Cari satu baris berdasarkan nilai di kolom ID. Mengembalikan null jika tidak ada. */
    public function findRowById(string $sheetName, string $idColumn, string $id): ?array
    {
        foreach ($this->getSheetRows($sheetName) as $row) {
            if (($row[$idColumn] ?? null) === $id) {
                return $row;
            }
        }
        return null;
    }

    // ------------------------------------------------------------------
    // Tulis
    // ------------------------------------------------------------------

    /**
     * Tambah satu baris di akhir data. $data = ['kolom' => 'nilai'], diurutkan
     * sesuai header sheet. Kolom yang tidak ada di $data diisi kosong.
     */
    public function appendSheetRow(string $sheetName, array $data): void
    {
        $headers = $this->getHeaders($sheetName);
        $values = $this->orderByHeaders($headers, $data);

        $this->call(function () use ($sheetName, $values) {
            $body = new ValueRange(['values' => [$values]]);
            $this->service->spreadsheets_values->append(
                $this->spreadsheetId,
                $this->range($sheetName),
                $body,
                ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS']
            );
        });
    }

    /** Tambah banyak baris sekaligus dalam satu panggilan API. @param array<int,array<string,mixed>> $rows */
    public function appendSheetRows(string $sheetName, array $rows): void
    {
        if ($rows === []) {
            return;
        }
        $headers = $this->getHeaders($sheetName);
        $values = array_map(fn ($d) => $this->orderByHeaders($headers, $d), array_values($rows));

        $this->call(function () use ($sheetName, $values) {
            $body = new ValueRange(['values' => $values]);
            $this->service->spreadsheets_values->append(
                $this->spreadsheetId,
                $this->range($sheetName),
                $body,
                ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS']
            );
        });
    }

    /**
     * Ubah banyak baris sekaligus dalam satu panggilan API.
     * @param array<int,array<string,mixed>> $updates [nomorBaris => [kolom => nilai]]
     */
    public function updateSheetRows(string $sheetName, array $updates): void
    {
        if ($updates === []) {
            return;
        }
        $headers = $this->getHeaders($sheetName);
        $operations = [];
        foreach ($updates as $rowNumber => $data) {
            if ((int) $rowNumber < 2) {
                throw new RuntimeException('Baris 1 adalah header dan tidak boleh diubah.');
            }
            foreach ($data as $column => $value) {
                $idx = array_search($column, $headers, true);
                if ($idx === false) {
                    throw new RuntimeException("Kolom '{$column}' tidak ada di sheet '{$sheetName}'.");
                }
                $operations[] = [
                    'range'  => "'{$sheetName}'!" . $this->columnLetter((int) $idx) . (int) $rowNumber,
                    'values' => [[$value]],
                ];
            }
        }
        $this->batchUpdateSheets($operations);
    }

    /** Ubah satu baris (nomor baris asli di sheet). Hanya kolom di $data yang berubah. */
    public function updateSheetRow(string $sheetName, int $rowNumber, array $data): void
    {
        if ($rowNumber < 2) {
            throw new RuntimeException('Baris 1 adalah header dan tidak boleh diubah.');
        }
        $headers = $this->getHeaders($sheetName);

        $operations = [];
        foreach ($data as $column => $value) {
            $idx = array_search($column, $headers, true);
            if ($idx === false) {
                throw new RuntimeException("Kolom '{$column}' tidak ada di sheet '{$sheetName}'.");
            }
            $operations[] = [
                'range'  => "'{$sheetName}'!" . $this->columnLetter((int) $idx) . $rowNumber,
                'values' => [[$value]],
            ];
        }
        $this->batchUpdateSheets($operations);
    }

    /**
     * Tulis banyak range dalam satu request.
     * @param array<int,array{range:string,values:array}> $operations
     * Catatan: ini satu panggilan API, tetapi BUKAN transaksi ACID lintas sheet.
     */
    public function batchUpdateSheets(array $operations): void
    {
        if ($operations === []) {
            return;
        }
        $this->call(function () use ($operations) {
            $data = array_map(fn ($op) => new ValueRange($op), $operations);
            $body = new BatchUpdateValuesRequest(['valueInputOption' => 'RAW', 'data' => $data]);
            $this->service->spreadsheets_values->batchUpdate($this->spreadsheetId, $body);
        });
    }

    /** Menulis header jika baris 1 sheet masih kosong. Tidak menimpa header yang ada. */
    public function ensureHeaders(string $sheetName, array $headers): bool
    {
        if ($this->getHeaders($sheetName) !== []) {
            return false;
        }
        $this->batchUpdateSheets([[
            'range'  => "'{$sheetName}'!A1",
            'values' => [$headers],
        ]]);
        return true;
    }

    // ------------------------------------------------------------------
    // Internal
    // ------------------------------------------------------------------

    /** @return string[] */
    private function getHeaders(string $sheetName): array
    {
        $res = $this->call(fn () => $this->service->spreadsheets_values->get(
            $this->spreadsheetId,
            "'{$sheetName}'!1:1",
            ['valueRenderOption' => 'UNFORMATTED_VALUE']
        ));
        return array_map('strval', $res->getValues()[0] ?? []);
    }

    private function orderByHeaders(array $headers, array $data): array
    {
        if ($headers === []) {
            throw new RuntimeException('Sheet belum memiliki header.');
        }
        foreach (array_keys($data) as $key) {
            if (!in_array($key, $headers, true)) {
                throw new RuntimeException("Kolom '{$key}' tidak ada di header sheet.");
            }
        }
        return array_map(fn ($h) => $data[$h] ?? '', $headers);
    }

    /**
     * Nilai sel mentah (UNFORMATTED_VALUE) menjadi string yang konsisten,
     * tidak bergantung pada bahasa/locale spreadsheet.
     */
    private function cellToString(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }
        return (string) $value;
    }

    private function range(string $sheetName): string
    {
        return "'{$sheetName}'";
    }

    /** 0 => A, 25 => Z, 26 => AA */
    private function columnLetter(int $index): string
    {
        $letter = '';
        for ($i = $index + 1; $i > 0; $i = intdiv($i - 1, 26)) {
            $letter = chr(65 + (($i - 1) % 26)) . $letter;
        }
        return $letter;
    }

    /** Menerjemahkan error Google API menjadi pesan yang jelas. */
    private function call(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (GoogleServiceException $e) {
            $code = $e->getCode();
            $hint = match (true) {
                $code === 403 => 'Akses ditolak. Pastikan spreadsheet di-share ke email service account sebagai Editor, dan Google Sheets API sudah diaktifkan.',
                $code === 404 => 'Spreadsheet/sheet tidak ditemukan. Periksa GOOGLE_SPREADSHEET_ID dan nama sheet.',
                $code === 429 => 'Kuota Google API terlampaui. Coba lagi beberapa saat.',
                $code === 400 => 'Permintaan tidak valid (periksa nama sheet/range).',
                default       => 'Kesalahan Google API.',
            };
            throw new RuntimeException("{$hint} [HTTP {$code}] " . $e->getMessage(), $code, $e);
        } catch (\Throwable $e) {
            throw new RuntimeException('Gagal terhubung ke Google Sheets: ' . $e->getMessage(), 0, $e);
        }
    }
}
