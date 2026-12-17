<div align="center">

# 🛒 Sistem Manajemen Toko Sembako

**Kasir, stok, bon pelanggan, dan laporan laba untuk toko kelontong,**
**dibangun di atas Google Sheets + Google Apps Script. Tanpa server, tanpa biaya hosting.**

![Status](https://img.shields.io/badge/status-Tahap%201%20selesai-brightgreen)
![Backend](https://img.shields.io/badge/backend-Google%20Apps%20Script-4285F4)
![Database](https://img.shields.io/badge/database-Google%20Sheets-0F9D58)
![Bahasa](https://img.shields.io/badge/bahasa-Indonesia-red)
![Zona waktu](https://img.shields.io/badge/zona%20waktu-Asia%2FJakarta-orange)

</div>

---

## ✨ Tentang proyek

Aplikasi web untuk membantu operasional toko sembako keluarga yang selama ini masih mencatat secara manual.

| Pengguna | Perangkat | Peran |
|---|---|---|
| 👩 Pemilik toko | Smartphone | **Owner**: akses penuh, termasuk laporan laba |
| 🧑‍💻 Kasir | Laptop | **Cashier**: transaksi, stok, bon (sesuai izin) |

Keduanya memakai aplikasi yang sama dan database yang sama. Pemilik toko **tidak perlu membuka Google Sheets** sama sekali.

> 🎯 **Prinsip utama:** angka harus akurat. Stok, pembayaran, piutang, dan laba dihitung di backend dan dicatat dengan jejak yang bisa diaudit. Tampilan bagus tidak berarti apa-apa kalau hitungannya salah.

---

## 🧩 Fitur yang direncanakan

| | Modul | Isi |
|---|---|---|
| 🧾 | **Kasir** | Keranjang, pencarian produk/barcode, diskon, tunai/transfer/QRIS, kembalian, nota cetak |
| 📦 | **Produk & Kategori** | Satuan (pcs, kg, liter, dus), kuantitas desimal, stok minimum, nonaktifkan tanpa menghapus riwayat |
| 🏬 | **Inventaris** | Stok rendah/habis, penyesuaian stok dengan alasan, riwayat pergerakan stok |
| 🚚 | **Pembelian** | Catat belanja dari pemasok, stok bertambah, modal rata-rata tertimbang otomatis |
| 📒 | **Bon / Piutang** | Cicilan berkali-kali, sisa tagihan, status unpaid / partial / paid |
| 💸 | **Pengeluaran** | Biaya operasional, terpisah dari pembelian stok |
| 📊 | **Laporan** | Omzet, HPP, laba kotor, laba bersih, produk terlaris, grafik |

---

## 🏗️ Arsitektur

```mermaid
flowchart TD
    A["👩 Owner<br/>Smartphone"] --> F
    B["🧑‍💻 Kasir<br/>Laptop"] --> F
    F["Frontend<br/>HTML · CSS · JavaScript"] -->|google.script.run| G
    G["Google Apps Script<br/>validasi · role · lock · logika bisnis"] --> S
    S[("Google Sheets<br/>14 sheet · privat")]
```

**Aturan arsitektur**

- Frontend **tidak pernah** menyentuh spreadsheet. Semua baca/tulis lewat backend.
- Backend memvalidasi semua input dan memeriksa role di setiap fungsi. Tombol yang disembunyikan di frontend tidak dianggap pengamanan.
- Harga dan total selalu dihitung ulang di backend, tidak dipercaya dari browser.
- Aplikasi **online-first**. Transaksi dianggap berhasil hanya setelah server mengonfirmasi.
- Aplikasi bisa dibuka dan ditambahkan ke layar utama lewat browser, tetapi **bukan PWA penuh** (tanpa service worker/offline).

---

## 🗄️ Database: 14 sheet

```mermaid
erDiagram
    USERS ||--o{ SALES : "kasir"
    USERS ||--o{ PURCHASES : "mencatat"
    USERS ||--o{ EXPENSES : "mencatat"
    USERS ||--o{ STOCK_MOVEMENTS : "mengubah"
    CUSTOMERS |o--o{ SALES : "bon"
    SUPPLIERS |o--o{ PURCHASES : "memasok"
    CATEGORIES ||--o{ PRODUCTS : "mengelompokkan"
    SALES ||--|{ SALE_ITEMS : "berisi"
    SALES ||--o{ SALE_PAYMENTS : "dibayar"
    SALES ||--o| RECEIVABLES : "piutang"
    PRODUCTS ||--o{ SALE_ITEMS : "terjual"
    PRODUCTS ||--o{ PURCHASE_ITEMS : "dibeli"
    PRODUCTS ||--o{ STOCK_MOVEMENTS : "bergerak"
    PURCHASES ||--|{ PURCHASE_ITEMS : "berisi"
```

| Kelompok | Sheet |
|---|---|
| Master | `Users` · `Categories` · `Products` · `Customers` · `Suppliers` |
| Penjualan | `Sales` · `Sale_Items` · `Sale_Payments` · `Receivables` |
| Pembelian | `Purchases` · `Purchase_Items` |
| Lain-lain | `Expenses` · `Stock_Movements` · `Settings` |

### Aturan data

- **ID unik:** `PRD-3F9A1C07B2` (awalan jenis + 10 karakter acak).
- **Nomor nota:** `INV-20261128-0001`. **Nomor pembelian:** `PB-20261128-0001`.
- **Uang** disimpan sebagai Rupiah bulat. **Kuantitas** maksimal 3 desimal. **Modal/harga beli** maksimal 2 desimal.
- **Snapshot:** nama, satuan, harga jual, dan harga modal disalin ke detail transaksi, sehingga mengubah harga produk tidak merusak laporan lama.
- **Soft delete:** data bertransaksi tidak dihapus, hanya dinonaktifkan atau dibatalkan dengan alasan.
- **Stok** hanya berubah lewat `Stock_Movements`. `quantity` bertanda (masuk positif, keluar negatif), dengan rumus `stock_after = stock_before + quantity`.
- Kolom ID, barcode, dan nomor HP diformat **teks** agar angka `0` di depan tidak hilang.

---

## 🧮 Rumus bisnis

```text
subtotal        = quantity × selling_price
total_amount    = Σ subtotal − discount_amount
sisa tagihan    = total_amount − (pembayaran − refund)

modal rata-rata baru =
   (stok_lama × modal_lama + qty_beli × harga_beli) / (stok_lama + qty_beli)

OMZET        = total penjualan selesai (setelah diskon)
HPP          = Σ quantity × cost_price (snapshot saat transaksi)
LABA KOTOR   = Omzet − HPP
LABA BERSIH  = Laba kotor − pengeluaran operasional
```

Transaksi yang dibatalkan tidak masuk laporan penjualan dan laba.

---

## 🗺️ Roadmap

- [x] **Tahap 1**: Perancangan database (skema, setup otomatis, data contoh, pemeriksaan konsistensi)
- [ ] **Tahap 2**: Backend dasar (login, hash password, role, penanganan error)
- [ ] **Tahap 3**: Manajemen produk & kategori
- [ ] **Tahap 4**: Inventaris & penyesuaian stok
- [ ] **Tahap 5**: Modul kasir (lock, anti transaksi ganda, nota)
- [ ] **Tahap 6**: Pembelian & modal rata-rata
- [ ] **Tahap 7**: Piutang / bon
- [ ] **Tahap 8**: Pengeluaran & laporan
- [ ] **Tahap 9**: Deployment, uji multi-user, backup

---

## 📁 Struktur proyek (Tahap 1)

```text
toko/
├── .clasp.json          ← penghubung ke proyek Apps Script (dibuat clasp)
├── appsscript.json      ← manifest: zona waktu Asia/Jakarta, runtime V8
├── Config.gs            ← skema 14 sheet, enum, relasi, pengaturan awal
├── Database.gs          ← akses Sheets: readAllObjects_, appendObjects_ (batch)
├── Helpers.gs           ← ID, nomor nota, pembulatan, modal rata-rata tertimbang
├── Setup.gs             ← setupDatabase, checkDatabaseStructure, testIdGenerators
├── Integrity.gs         ← checkDataConsistency (stok, piutang, relasi, duplikat)
└── SampleData.gs        ← seedSampleData / clearSampleData (data uji)
```

---

## 🚀 Memulai

### Prasyarat

- Akun Google pribadi
- [Node.js](https://nodejs.org) (LTS) dan [clasp](https://github.com/google/clasp)
- VS Code (opsional, untuk menulis kode)

### 1. Siapkan spreadsheet

1. Unggah `DB_Toko_Sembako.xlsx` ke Google Drive.
2. Buka file itu, lalu **File → Save as Google Sheets**. Langkah ini wajib, supaya Apps Script bisa dipasang.
3. Buka **Extensions → Apps Script**, lalu salin **Script ID** dari *Project Settings → IDs*.

### 2. Pasang clasp

```bash
npm install -g @google/clasp
clasp login
```

Di layar izin Google, **centang semua izin** (*Select all*). Lalu aktifkan **Google Apps Script API** di <https://script.google.com/home/usersettings>.

### 3. Kirim kode

```bash
cd toko
echo '{"scriptId":"ISI_SCRIPT_ID","rootDir":"."}' > .clasp.json
clasp push
clasp open-script
```

### 4. Jalankan dan uji (di editor Apps Script di browser)

Pilih fungsi di dropdown atas lalu klik **Run**. Baca hasilnya di *Execution log*.

| # | Fungsi | Hasil yang benar |
|---|---|---|
| 1 | `setupDatabase` | 14 sheet siap, `✔ setupDatabase selesai.` |
| 2 | `checkDatabaseStructure` | `✔ Struktur database sesuai skema (14 sheet).` |
| 3 | `testIdGenerators` | ID `PRD-XXXXXXXXXX` dan nomor `INV-…-0001` |
| 4 | `seedSampleData` | Data contoh masuk ke 12 sheet |
| 5 | `checkDataConsistency` | `✔ Tidak ada masalah konsistensi data.` |
| 6 | `clearSampleData` | Hanya baris `…-DEMOnnn` yang terhapus |

`setupDatabase()` **aman dijalankan berulang kali**: tidak pernah menghapus atau menimpa data.

---

## 🧪 Data uji dengan jawaban yang sudah diketahui

Data contoh dirancang agar hasil laporan nanti bisa dicek dengan tangan:

| Besaran | Nilai |
|---|---|
| Omzet | Rp250.000 |
| HPP | Rp217.750 |
| Laba kotor | Rp32.250 |
| Pengeluaran | Rp30.000 |
| **Laba bersih** | **Rp2.250** |
| Total piutang | Rp100.000 |
| Modal rata-rata beras setelah pembelian ke-2 | Rp12.690,48 |
| Produk stok rendah | 1 (Sabun Mandi) |

Cakupan data uji: diskon, bon yang dicicil dua kali (tunai lalu transfer), kuantitas desimal (2,5 kg), dan modal rata-rata tertimbang. Akun contoh **nonaktif** dan tanpa password, jadi tidak bisa dipakai login.

---

## 🔒 Keamanan

- Spreadsheet bersifat **privat**. Jangan dibagikan ke kasir.
- Password disimpan sebagai **hash + salt**, tidak pernah plaintext (Tahap 2).
- Role diperiksa di backend pada setiap fungsi.
- `LockService` dipakai agar dua transaksi bersamaan tidak membuat stok minus.
- `idempotency_key` mencegah transaksi atau pembayaran tersimpan dua kali.

> ⚠️ Google Sheets **bukan** database ACID. `LockService` mencegah tabrakan, tetapi tidak membuat penulisan ke banyak sheet menjadi atomik. Karena itu ada `checkDataConsistency()` dan strategi pemulihan di tahap kasir. Jika transaksi harian sudah ribuan baris per bulan, pertimbangkan pindah ke PostgreSQL/MySQL.

---

## 🛠️ Pemecahan masalah

| Gejala | Penyebab & solusi |
|---|---|
| `npm: command not found` | Node.js belum terpasang. Pasang lewat [nvm](https://github.com/nvm-sh/nvm) atau paket distro. |
| Terminal VS Code tanpa `sudo`/`dnf`/`apt` | VS Code versi Flatpak berjalan di kotak terisolasi. Pakai terminal sistem. |
| `Request had insufficient authentication scopes` | Login clasp kurang izin. `clasp logout`, hapus akses clasp di `myaccount.google.com/permissions`, `clasp login` ulang dan **centang semua izin**. |
| `User has not enabled the Apps Script API` | Aktifkan di <https://script.google.com/home/usersettings> dengan akun yang sama dengan clasp, tunggu beberapa menit. |
| `Sheet "X" tidak ditemukan` | Jalankan `setupDatabase()` lebih dulu. |
| `HEADER TIDAK COCOK` | Baris 1 sheet diubah manual. Kembalikan nama kolom sesuai `Config.gs`. |
| `Spreadsheet database tidak ditemukan` | Script dibuat dari script.google.com, bukan dari Extensions → Apps Script di dalam Sheets. |

---

## 💾 Backup

Salin spreadsheet secara berkala: **File → Make a copy** (beri tanggal pada namanya), atau gunakan **File → Version history** untuk memulihkan perubahan yang tidak disengaja. Prosedur backup terjadwal akan dilengkapi di Tahap 9.

---

<div align="center">

Dibuat untuk toko keluarga 🏠 · Fokus pada **akurasi data**, bukan sekadar tampilan.

</div>
