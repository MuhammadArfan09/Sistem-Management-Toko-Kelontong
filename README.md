<div align="center">

# 🛒 Toko Sembako Fanfin

**Kasir, stok, pembelian, bon pelanggan, dan laporan laba untuk toko sembako.**
**PHP native + Google Sheets sebagai database. Tanpa MySQL, tanpa framework berat.**

![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.1-777BB4?logo=php&logoColor=white)
![Google Sheets](https://img.shields.io/badge/database-Google%20Sheets-0F9D58?logo=googlesheets&logoColor=white)
![Tailwind](https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4-FF6384?logo=chartdotjs&logoColor=white)
![Zona waktu](https://img.shields.io/badge/zona%20waktu-Asia%2FJakarta-orange)
![Bahasa](https://img.shields.io/badge/bahasa-Indonesia-red)

</div>

---

## ✨ Tentang

Aplikasi web untuk menggantikan pencatatan manual di **Toko Sembako Fanfin** (Karangploso, Kabupaten Malang). Dua orang memakainya setiap hari:

| Pengguna | Perangkat | Peran |
|---|---|---|
| 👩 Pemilik toko | Smartphone | **Owner**: akses penuh, laporan laba, kelola data |
| 🧑‍💻 Kasir | Laptop | **Cashier**: transaksi, lihat produk, bon (bila diizinkan) |

Pemilik **tidak perlu membuka Google Sheets**. Semua dilakukan lewat aplikasi, dan data tersimpan terpusat di satu spreadsheet.

> 🎯 **Prinsip utama:** angka harus akurat. Stok, pembayaran, bon, dan laba dihitung di server, dicatat dengan jejak, dan bisa diperiksa ulang.

---

## 🧩 Fitur

| | Modul | Isi |
|---|---|---|
| 🧾 | **Kasir** | Cari produk atau scan barcode/SKU, keranjang, diskon (hanya owner), tunai / transfer / QRIS, kembalian, nota cetak, keranjang tetap ada saat halaman dimuat ulang |
| 📦 | **Produk & Kategori** | Satuan, kuantitas desimal (mis. 0,5 kg) hanya untuk produk yang mengizinkan, stok minimum, nonaktifkan tanpa menghapus riwayat |
| 🏬 | **Inventaris** | Stok rendah/habis, penyesuaian stok dengan alasan, riwayat pergerakan stok |
| 🚚 | **Pembelian & Pemasok** | Catat belanja, stok bertambah, modal rata-rata tertimbang diperbarui otomatis |
| 📒 | **Pelanggan & Bon** | Bon dengan uang muka, cicilan berkali-kali sampai lunas, status unpaid / partial / paid |
| 💸 | **Pengeluaran** | Biaya operasional, terpisah dari pembelian stok |
| 📊 | **Dashboard & Laporan** | Omzet, HPP, laba kotor, laba bersih, produk terlaris, grafik (Chart.js) |
| 🕵️ | **Audit** | Perubahan penting dicatat ke sheet `Audit_Logs` |
| 💾 | **Cadangan** | Ekspor semua sheet ke CSV + ZIP, simpan 14 cadangan terakhir |

---

## 🏗️ Arsitektur

```mermaid
flowchart TD
    A["👩 Owner (HP)"] --> W
    B["🧑‍💻 Kasir (laptop)"] --> W
    W["public/index.php<br/>Router"] --> M["Middleware<br/>Session · CSRF · Auth · Role"]
    M --> C["Controllers"]
    C --> S["Services<br/>logika bisnis"]
    S --> R["Repositories"]
    R --> G["SheetsRepository<br/>Google Sheets API"]
    G --> D[("Google Sheets<br/>14 sheet + Audit_Logs")]
    S -. kunci file .-> L["storage/locks"]
```

Aliran satu permintaan: **Router → Middleware → Controller → Service → Repository → Google Sheets**. Aturan bisnis hanya ada di *Service*, jadi tampilan tidak bisa melewatinya.

### Struktur folder

```text
tokofanfin/
├── public/                 ← document root web (hanya folder ini yang boleh terbuka)
│   ├── index.php           ← pintu masuk + daftar rute
│   └── assets/             ← css (hasil build), js (app, cashier, purchases, charts), vendor/chart.umd.js
├── app/
│   ├── Config/             ← config.php, sheets.php, schema.php (14 sheet)
│   ├── Core/               ← Router, Session, Lock, Env, Permissions, View, Services
│   ├── Middleware/         ← Auth, Role, Csrf
│   ├── Controllers/        ← satu controller per menu
│   ├── Services/           ← Sales, Purchase, Product, Inventory, Receivable, Report, Backup, Audit, ...
│   ├── Repositories/       ← akses data per sheet
│   └── Helpers/            ← Request, Response, Format, IdGenerator, Ui
├── resources/              ← views (pages, layouts, components) + css Tailwind
├── scripts/                ← alat baris perintah (cek database, buat akun, cadangan)
├── tests/                  ← 8 berkas uji + FakeSheets (sheet tiruan di memori)
├── storage/                ← credentials, backups, locks, logs, ratelimit (tidak masuk Git)
└── docs/                   ← panduan uji dan cadangan
```

---

## 🗄️ Database: Google Sheets

Struktur resminya ada di [`app/Config/schema.php`](app/Config/schema.php).

| Kelompok | Sheet |
|---|---|
| Master | `Users` · `Categories` · `Products` · `Customers` · `Suppliers` |
| Penjualan | `Sales` · `Sale_Items` · `Sale_Payments` · `Receivables` |
| Pembelian | `Purchases` · `Purchase_Items` |
| Lain-lain | `Expenses` · `Stock_Movements` · `Settings` |
| Otomatis | `Audit_Logs` (dibuat sendiri saat pertama dipakai, tidak menimpa data) |

### Aturan data

- **Snapshot:** nama, satuan, harga jual, dan harga modal disalin ke detail transaksi, jadi mengubah harga produk tidak merusak laporan lama.
- **Soft delete:** produk dan kategori dinonaktifkan, tidak dihapus.
- **Stok** hanya berubah lewat `Stock_Movements`, dan tidak boleh negatif.
- **Idempotensi:** tiap transaksi/pembayaran membawa `idempotency_key`, sehingga tombol Bayar yang ditekan dua kali atau jaringan yang putus tidak membuat transaksi ganda.
- **Kunci file (`flock`)** mencegah dua permintaan menulis bersamaan.

> ⚠️ Google Sheets bukan database transaksional. Kunci mencegah tabrakan, tetapi tidak membuat penulisan ke banyak sheet atomik. Karena itu ada pemeriksaan `composer check` (lihat bagian Perintah).

### Rumus

```text
total            = Σ (quantity × harga jual) − diskon
sisa tagihan     = total − (pembayaran − refund)

modal rata-rata baru =
   (stok_lama × modal_lama + qty_beli × harga_beli) / (stok_lama + qty_beli)

OMZET        = penjualan selesai (setelah diskon)
HPP          = Σ quantity × cost_price   ← snapshot saat transaksi
LABA KOTOR   = Omzet − HPP
LABA BERSIH  = Laba kotor − pengeluaran operasional
```

---

## 🔐 Hak akses

| Menu | Owner | Kasir |
|---|:---:|:---:|
| Dashboard, Kasir, Riwayat Transaksi | ✅ | ✅ |
| Produk | kelola | lihat saja |
| Diskon di kasir | ✅ | ❌ |
| Piutang / bon | ✅ | ⚙️ bila diizinkan |
| Kategori, Inventaris, Pembelian, Pemasok, Pelanggan, Pengeluaran, Laporan | ✅ | ❌ (403) |

⚙️ Izin bon untuk kasir diatur di sheet `Settings`: baris dengan `setting_key` = `cashier_receivable_access`, nilai `TRUE`. Izin diperiksa ulang tiap 10 menit.

Role selalu diperiksa **di server** (`RoleMiddleware`), bukan hanya dengan menyembunyikan menu.

---

## 🚀 Instalasi

### Prasyarat

PHP ≥ 8.1 (ekstensi `curl`, `mbstring`, `zip`), [Composer](https://getcomposer.org), Node.js, dan akun Google.

### 1. Pasang dependensi

```bash
composer install
npm install            # otomatis menyalin Chart.js ke public/assets/vendor
npm run build:css      # membuat public/assets/css/app.css (tidak disimpan di Git)
```

### 2. Siapkan Google Sheets API

1. Di [Google Cloud Console](https://console.cloud.google.com), buat proyek lalu aktifkan **Google Sheets API**.
2. Buat **Service Account**, lalu buat kunci **JSON**.
3. Simpan kunci di `storage/credentials/service-account.json`.
4. Buat spreadsheet dengan 14 sheet sesuai [`schema.php`](app/Config/schema.php) (nama sheet dan urutan kolom harus persis sama).
5. **Bagikan spreadsheet** ke email service account (`...@...iam.gserviceaccount.com`) sebagai **Editor**.

### 3. Atur `.env`

```bash
cp .env.example .env
```

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

GOOGLE_SPREADSHEET_ID=<ID dari URL spreadsheet>
GOOGLE_CREDENTIALS_PATH=storage/credentials/service-account.json
GOOGLE_APPLICATION_NAME="Toko Sembako"
```

Untuk produksi: `APP_ENV=production` dan `APP_DEBUG=false`.

### 4. Periksa koneksi lalu buat akun

```bash
php scripts/test_sheets.php       # tes baca/tulis ke Google Sheets
php scripts/check_database.php    # cocokkan header semua sheet dengan schema.php
php scripts/create_owner.php      # akun owner pertama (ditolak jika owner aktif sudah ada)
php scripts/create_cashier.php    # akun kasir
```

### 5. Jalankan

```bash
composer serve        # http://localhost:8000
```

Di server sungguhan, arahkan **document root ke folder `public/`**. `public/.htaccess` sudah menangani rute untuk Apache.

---

## 🧰 Perintah

| Perintah | Fungsi |
|---|---|
| `composer serve` | Server pengembangan di `localhost:8000` |
| `composer test` | Semua uji otomatis (tanpa internet, memakai `FakeSheets`) |
| `composer check` | Periksa konsistensi data (hanya membaca) |
| `composer backup` | Cadangan CSV + ZIP semua sheet |
| `npm run dev:css` | Tailwind mode pantau saat mengubah tampilan |
| `npm run build:css` | Build CSS final (minify) |

Skrip tambahan di `scripts/`: `check_database.php`, `test_sheets.php`, `create_owner.php`, `create_cashier.php`, `backup_sheets.php --keep=14`, `check_sales_integrity.php`.

---

## 🧪 Pengujian

```bash
composer test
```

Delapan berkas uji mencakup login dan pembatasan percobaan, produk dan kategori, inventaris, penjualan (idempotensi, stok tidak negatif, diskon hanya owner), pembelian dan modal rata-rata, bon dan cicilan, pengeluaran dan laporan, serta cadangan. Hasil yang benar: `0 gagal`.

Yang **tidak** diuji otomatis: koneksi Google Sheets asli, tampilan di HP, printer nota, dan grafik. Gunakan daftar uji manual di [`docs/PANDUAN_UJI_DAN_CADANGAN.md`](docs/PANDUAN_UJI_DAN_CADANGAN.md), dan lakukan di **salinan** spreadsheet, bukan data asli.

---

## 💾 Cadangan & pemulihan

```bash
composer backup
```

Hasil: `storage/backups/YYYYmmdd-HHMMSS/` (satu CSV per sheet + `manifest.json`) dan berkas `.zip`-nya.

Jadwal harian jam 22.00 (Linux):

```bash
0 22 * * * cd /path/ke/tokofanfin && php scripts/backup_sheets.php >> storage/logs/backup.log 2>&1
```

Cek `storage/logs/backup.log`: tiap malam harus ada `[OK]`. Salin cadangan ke tempat lain (flashdisk atau Drive pribadi) minimal seminggu sekali. Cara pemulihan lengkap ada di panduan di folder `docs/`.

> Cadangan berisi **data pelanggan dan hash password**. Jangan dikirim lewat chat atau email umum.

---

## 🛡️ Keamanan

- Password disimpan dengan `password_hash()`, dan `password_verify()` tetap dijalankan walau username tidak ada (waktu respons seragam).
- **Pembatasan login:** 5 kegagalan per 15 menit untuk kombinasi username + IP.
- **Sesi:** habis setelah 2 jam tanpa aktivitas atau 12 jam sejak login.
- **CSRF:** token per sesi pada semua aksi yang mengubah data.
- Header keamanan: `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Cache-Control: no-store`.
- `.env`, kunci service account, cadangan, dan log tidak masuk Git (lihat `.gitignore`).
- Halaman `/setup-check` hanya untuk owner dan hanya aktif jika `APP_ENV=local`.

### Sebelum go-live

- [ ] `http://alamat-anda/.env` dan `/storage/credentials/` menghasilkan 404/403.
- [ ] Document root web adalah `public/`.
- [ ] Berkas kunci service account berizin `600`, tidak ada di Git atau ZIP yang dibagikan.
- [ ] Spreadsheet hanya dibagikan ke email service account dan akun keluarga.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] Kata sandi owner dan kasir berbeda, panjang, tidak dipakai di tempat lain.

---

## 🗺️ Daftar rute

| Area | Rute | Akses |
|---|---|---|
| Autentikasi | `/login`, `/logout` | umum |
| Dashboard | `/dashboard` | semua |
| Kasir & transaksi | `/cashier`, `/sales`, `/sales/receipt`, `/api/pos/*`, `/api/sales` | semua |
| Produk | `/products` (+ `create`, `edit`, `toggle`) | owner kelola, kasir lihat |
| Inventaris | `/inventory`, `/inventory/adjust`, `/inventory/movements` | owner |
| Pemasok & pembelian | `/suppliers`, `/purchases` (+ `create`, `view`) | owner |
| Pelanggan & bon | `/customers`, `/receivables` (+ `view`, `pay`) | owner; bon juga kasir bila diizinkan |
| Pengeluaran, laporan, kategori | `/expenses`, `/reports`, `/categories` | owner |

---

## ⚠️ Batasan yang diketahui

- **Pembatalan** transaksi dan pembelian belum ada. Koreksi stok lewat *Inventaris → Sesuaikan*.
- Kecepatan mengikuti Google Sheets (sekitar 1–3 detik per transaksi).
- Kunci file hanya berlaku untuk **satu server**.
- Laporan membaca seluruh transaksi, jadi melambat jika data mencapai puluhan ribu baris. Pada titik itu, pertimbangkan pindah ke MySQL/PostgreSQL.
- Aplikasi **online-first**: butuh internet saat menyimpan transaksi.

---

## 🛠️ Pemecahan masalah

| Gejala | Penyebab & solusi |
|---|---|
| `Folder vendor belum ada` | Jalankan `composer install`. |
| Tampilan tanpa gaya | Jalankan `npm run build:css` (CSS hasil build tidak disimpan di Git). |
| Grafik tidak muncul | Jalankan `npm install` agar `public/assets/vendor/chart.umd.js` terbentuk. |
| `check_database.php` melapor header tidak sesuai | Samakan baris 1 sheet dengan `app/Config/schema.php`. |
| Error 403 dari Google API | Spreadsheet belum dibagikan ke email service account sebagai Editor, atau Google Sheets API belum diaktifkan. |
| `Folder storage/locks tidak dapat dibuat` | Beri izin tulis pada folder `storage/` untuk user web server. |
| Login tertahan | 5 kegagalan dalam 15 menit. Tunggu, atau hapus berkas di `storage/ratelimit/`. |

---

## 🧭 Rencana ke depan

- [ ] Pembatalan transaksi dan pembelian dengan jejak audit
- [ ] Utang ke pemasok (pembayaran dan jatuh tempo)
- [ ] Notifikasi stok menipis
- [ ] Mode offline untuk kasir

---

<div align="center">

Dibuat untuk Toko Sembako Fanfin 🏠 · Fokus pada **akurasi data**, bukan sekadar tampilan.

</div>
