<div align="center">

<img src="public/icons/banner.svg" alt="Toko Sembako Fanfin: dari belanja stok sampai bon lunas, tercatat rapi" width="900">

[Lihat alurnya](#satu-karung-dari-belanja-sampai-lunas) · [Instalasi](#instalasi) · [Panduan uji dan cadangan](docs/PANDUAN_UJI_DAN_CADANGAN.md) · [Struktur data](app/Config/schema.php)

</div>

> [!WARNING]
> Google Sheets bukan database transaksional. Kunci file mencegah dua permintaan menulis bersamaan, tetapi penulisan ke banyak sheet tidak atomik. Jalankan `composer check` untuk memeriksa konsistensi data.

Aplikasi ini menggantikan pencatatan manual di Toko Sembako Fanfin, Karangploso, Kabupaten Malang. Pemilik memakainya dari HP, kasir dari laptop. Dibuat dengan PHP native, tanpa MySQL.

- **Kasir.** Cari atau scan barang, bayar tunai, transfer, atau QRIS, lalu cetak nota. Keranjang tidak hilang saat halaman dimuat ulang.
- **Stok dan pembelian.** Belanja menambah stok dan memperbarui modal rata-rata. Setiap perubahan stok tercatat, dan stok tidak bisa negatif.
- **Bon.** Pelanggan bisa memberi uang muka dan mencicil sampai lunas.
- **Laporan.** Omzet, HPP, laba kotor, laba bersih, pengeluaran, dan produk terlaris.
- **Aman ditekan dua kali.** Tombol Bayar yang tertekan ulang tidak membuat transaksi ganda.

## Satu karung, dari belanja sampai lunas

Contoh dengan angka ilustrasi. Di rak ada 10 karung beras dengan modal Rp12.000 per karung.

**1. Belanja.** Pemilik membeli 5 karung lagi seharga Rp13.500. Stok menjadi 15, dan modal rata-rata dihitung ulang:

```text
(10 × 12.000 + 5 × 13.500) / 15 = 12.500
```

**2. Jual dengan bon.** Bu Sari (pelanggan contoh) mengambil 2 karung seharga Rp15.000 per karung, tetapi baru membayar Rp10.000.

```text
total          30.000
dibayar        10.000
sisa bon       20.000    status: partial
stok beras         13
```

**3. Lunas.** Beberapa hari kemudian Bu Sari membayar Rp20.000. Status bon berubah menjadi `paid`.

**4. Laporan.** Dari penjualan tadi, pemilik melihat:

```text
omzet          30.000
HPP            25.000    (2 × 12.500)
laba kotor      5.000
```

Harga jual dan modal disalin ke transaksi, jadi laporan ini tidak berubah saat harga beras naik bulan depan. Laba bersih adalah laba kotor dikurangi pengeluaran operasional. Semuanya dihitung di server.

## Instalasi

Butuh PHP 8.1+ (`curl`, `mbstring`, `zip`), Composer, Node.js, dan akun Google.

```sh
composer install
npm install
npm run build:css
cp .env.example .env
```

Lalu siapkan Google Sheets:

1. Aktifkan Google Sheets API di [Google Cloud Console](https://console.cloud.google.com).
2. Buat service account dan simpan kunci JSON di `storage/credentials/service-account.json`.
3. Buat spreadsheet dengan 14 sheet sesuai [`schema.php`](app/Config/schema.php). Nama sheet dan urutan kolom harus persis sama.
4. Bagikan spreadsheet ke email service account sebagai Editor.
5. Isi `GOOGLE_SPREADSHEET_ID` di `.env`.

Periksa koneksi, buat akun, dan jalankan:

```sh
php scripts/test_sheets.php
php scripts/check_database.php
php scripts/create_owner.php
php scripts/create_cashier.php
composer serve    # http://localhost:8000
```

## Hak akses

Owner bisa membuka semua menu. Kasir bisa membuka dashboard, kasir, dan riwayat transaksi, serta melihat produk. Kasir tidak bisa memberi diskon.

Kasir bisa mengelola bon jika `cashier_receivable_access` bernilai `TRUE` di sheet `Settings`.

## Perintah

| Perintah | Fungsi |
|---|---|
| `composer serve` | Menjalankan server pengembangan |
| `composer test` | Uji otomatis, tanpa internet |
| `composer check` | Memeriksa konsistensi data |
| `composer backup` | Mencadangkan semua sheet ke CSV dan ZIP |
| `npm run dev:css` | Membangun ulang CSS saat tampilan diubah |

Cadangan berisi data pelanggan dan hash password, jadi simpan di tempat pribadi.

## Sebelum dipakai di server

- Arahkan document root ke `public/`, dan pastikan `.env` serta `storage/` tidak bisa dibuka dari browser.
- Set `APP_ENV=production` dan `APP_DEBUG=false`.
- Pakai kata sandi yang berbeda untuk owner dan kasir.

## Belum bisa

- Membatalkan transaksi atau pembelian. Koreksi stok lewat **Inventaris → Sesuaikan**.
- Menyimpan transaksi tanpa internet.
- Berjalan di lebih dari satu server.
- Tetap cepat jika data sudah puluhan ribu baris.

## Isi repository

| Folder | Isi |
|---|---|
| `public/` | Pintu masuk web dan aset |
| `app/` | Controller, service, dan akses data |
| `resources/` | Tampilan dan CSS |
| `scripts/` | Alat baris perintah |
| `tests/` | Uji otomatis |
| `storage/` | Kredensial, cadangan, dan log |
| `docs/` | Panduan |
