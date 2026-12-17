# Toko Sembako — Tahap 1

PHP Native + Tailwind CSS + Google Sheets API (service account).

## 1. Kebutuhan

| Alat | Versi | Cek |
|---|---|---|
| PHP | 8.1+ (ekstensi: curl, mbstring, json, openssl) | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js + npm (untuk Tailwind) | 18+ | `node -v` |

## 2. Instalasi

```bash
cd toko-sembako
composer install
npm install
cp .env.example .env      # Windows: copy .env.example .env
```

## 3. Menyiapkan Google Sheets API (service account)

1. Buka https://console.cloud.google.com lalu buat **project** baru (mis. "Toko Sembako").
2. Menu **APIs & Services → Library** → cari **Google Sheets API** → **Enable**.
3. **APIs & Services → Credentials → Create credentials → Service account**. Beri nama, lalu selesai (peran tidak perlu diisi).
4. Buka service account tersebut → tab **Keys → Add key → Create new key → JSON**. File JSON terunduh.
5. Pindahkan file itu ke `storage/credentials/service-account.json` (di luar `public`, sudah di-ignore Git).
6. Buka isi JSON, salin nilai `client_email` (berbentuk `...@...iam.gserviceaccount.com`).
7. Buat Google Spreadsheet kosong di akun pribadi Anda → **Share** → tempel email tadi → peran **Editor**. Jangan dijadikan public.
8. Salin ID spreadsheet dari URL: `https://docs.google.com/spreadsheets/d/<INI_ID>/edit`.
9. Isi `.env`:

```env
GOOGLE_SPREADSHEET_ID=<INI_ID>
GOOGLE_CREDENTIALS_PATH=/path/absolut/ke/toko-sembako/storage/credentials/service-account.json
```

Windows: gunakan garis miring, mis. `C:/xampp/htdocs/toko-sembako/storage/credentials/service-account.json`.

**Service account vs OAuth:** service account tidak butuh login ulang/refresh token dan cocok untuk server. Kekurangannya, spreadsheet harus di-share manual ke emailnya (sudah tercakup di langkah 7). Untuk kasus ini service account lebih sederhana dan stabil.

## 4. Menjalankan

Terminal 1 — Tailwind (membangun `public/assets/css/app.css`):

```bash
npm run dev:css
```

Terminal 2 — server PHP:

```bash
composer serve
# atau: php -S localhost:8000 -t public public/index.php
```

Buka http://localhost:8000 lalu klik **Uji baca** dan **Uji tulis**.

Uji lewat terminal:

```bash
php scripts/test_sheets.php
```

Hasil sukses: judul spreadsheet tampil, dan sheet `_KoneksiTest` otomatis dibuat berisi 1 baris uji. Sheet ini boleh dihapus manual setelah tes.

## 5. Penjelasan folder

| Folder | Fungsi |
|---|---|
| `app/Core` | Router, View, pembaca `.env` |
| `app/Controllers` | Menerima request, memanggil service/repository |
| `app/Services` | Logika bisnis (stok, penjualan, dll — mulai Tahap 5+) |
| `app/Repositories` | Akses data; `SheetsRepository` = satu-satunya pintu ke Google Sheets |
| `app/Middleware` | Auth, role, CSRF (Tahap 4) |
| `app/Helpers` | Fungsi bantu (Response, Format) |
| `app/Config` | Konfigurasi dari `.env` |
| `public` | Document root: `index.php`, CSS, JS |
| `resources/views` | Tampilan (layout, komponen, halaman) |
| `resources/css` | Sumber Tailwind |
| `scripts` | Skrip CLI (uji koneksi, setup database) |
| `storage` | Log dan kredensial, tidak boleh diakses browser |
| `bootstrap` | Inisialisasi aplikasi |

## 6. Kemungkinan error

| Pesan | Penyebab / solusi |
|---|---|
| `Folder vendor belum ada` | Jalankan `composer install` |
| `File kredensial tidak ditemukan` | `GOOGLE_CREDENTIALS_PATH` salah; gunakan path absolut |
| `HTTP 403` | Spreadsheet belum di-share ke email service account, atau Sheets API belum di-Enable |
| `HTTP 404` | `GOOGLE_SPREADSHEET_ID` salah |
| Halaman tampil tanpa gaya | `public/assets/css/app.css` belum dibuat: jalankan `npm run build:css` |
| `Tidak tersedia` (404 JSON) | `APP_ENV` bukan `local` |

## Catatan keamanan Tahap 1

- Endpoint uji hanya aktif jika `APP_ENV=local`.
- Kredensial dan `.env` ada di `.gitignore`.
- Saat deploy, arahkan document root ke folder `public`.
# Sistem-Management-Toko-Kelontong
