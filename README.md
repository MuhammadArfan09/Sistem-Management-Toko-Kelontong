<div align="center">

# 🛒 Toko Sembako Fanfin

**Sistem manajemen toko sembako untuk stok yang akurat, kasir yang cepat, dan kasbon yang rapi.**

Dibuat untuk Toko Fanfin, Karangploso, Kabupaten Malang, Jawa Timur.

![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?logo=tailwindcss&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

[Fitur](#-fitur) · [Business Understanding](#-business-understanding) · [Instalasi](#-instalasi) · [Cara Pakai](#-cara-pakai-singkat) · [Kontribusi](#-berkontribusi)

</div>

---

## 👀 Sekilas

Bayangkan jam ramai di toko: pembeli antre, harga beras baru naik minggu lalu, ada pelanggan minta dicatat kasbon, dan Anda tidak yakin stok minyak goreng masih ada atau tidak.

Sistem ini dibuat untuk situasi seperti itu. Semua hal yang biasanya tercecer di buku tulis dikumpulkan di satu tempat, mulai dari stok, penjualan, pembelian, utang pelanggan, sampai laporan untung rugi.

> **Tujuannya sederhana:** pemilik tahu kondisi tokonya kapan saja, kasir bekerja lebih cepat, dan tidak ada lagi stok atau uang yang hilang tanpa jejak.

---

## ✨ Fitur

| | Fitur | Yang bisa dilakukan |
|---|-------|---------------------|
| 📦 | **Barang dan stok** | Catat barang dengan kategori, satuan (kg, liter, pcs, karung), serta harga eceran dan grosir. Dapat peringatan saat stok menipis atau barang hampir kedaluwarsa. |
| 💰 | **Kasir** | Transaksi cepat lewat pencarian nama atau scan barcode. Bayar tunai, transfer, QRIS, atau kasbon, lalu cetak struk. |
| 🚚 | **Pembelian dan supplier** | Catat barang masuk, stok bertambah otomatis, dan utang ke supplier lengkap dengan jatuh temponya. |
| 👥 | **Pelanggan dan kasbon** | Simpan data pelanggan langganan, pantau utang mereka, dan catat saat mereka melunasi. |
| 📊 | **Laporan** | Penjualan harian dan bulanan, laba rugi, nilai persediaan, dan barang paling laris. Bisa diekspor ke PDF dan Excel. |
| 🔐 | **Hak akses** | Tiga peran (pemilik, admin gudang, kasir) dengan akses yang berbeda. |

---

## 🎯 Business Understanding

### Latar Belakang

Toko sembako punya ciri khas yang membuat pengelolaannya cukup merepotkan. Jumlah jenis barangnya banyak, margin per barang tipis, harga beli sering berubah mengikuti pasar, dan transaksinya terjadi berulang kali sepanjang hari. Barang yang sama bisa dijual eceran maupun grosir, dengan satuan yang berbeda-beda (misalnya beras dibeli per karung 25 kg tapi dijual per kilo). Selain itu, banyak pelanggan langganan yang membeli secara kasbon.

Kalau semua itu dicatat manual di buku tulis atau Excel, cara ini jalan selama toko masih kecil, tapi makin lama makin sulit dipercaya datanya.

Toko Fanfin berlokasi di Karangploso, Kabupaten Malang, dan melayani kebutuhan pokok warga sekitar. Seiring bertambahnya jumlah barang dan pelanggan, pemilik membutuhkan sistem yang bisa menjaga stok tetap akurat, mencatat kasbon dengan rapi, dan menunjukkan keuntungan toko yang sebenarnya.

### Masalah yang Ingin Diselesaikan

| Masalah | Dampaknya |
|---------|-----------|
| 📉 **Stok tidak akurat** | Barang laris kehabisan tanpa disadari, sementara barang lain menumpuk sampai kedaluwarsa |
| 🏷️ **Harga jual tidak konsisten** | Harga beli naik tapi harga jual lupa disesuaikan, untung tipis atau malah rugi |
| 📒 **Kasbon sulit dilacak** | Utang pelanggan tercecer, jatuh tempo terlewat, penagihan tidak teratur |
| 🧾 **Utang ke supplier tidak terpantau** | Tagihan terlewat dan merusak hubungan dengan supplier |
| 🤷 **Laba bersih tidak jelas** | Omzet terlihat ramai, tapi untung sebenarnya baru ketahuan setelah hitung manual yang lama |
| 🐢 **Kasir lambat** | Menghitung belanjaan manual memakan waktu dan rawan salah hitung |
| 🕵️ **Rawan selisih** | Tanpa jejak catatan, sulit tahu di mana barang atau uang hilang |

### Tujuan Bisnis

1. Membuat data stok selalu sesuai dengan kondisi sebenarnya di toko.
2. Mempercepat dan merapikan proses transaksi di kasir.
3. Mengendalikan kasbon pelanggan dan utang ke supplier.
4. Memberi pemilik gambaran laba rugi yang jelas dan bisa dilihat kapan saja.
5. Mengurangi kerugian akibat barang kehabisan, menumpuk, atau kedaluwarsa.

### Pihak yang Terlibat

| Pihak | Kepentingan |
|-------|-------------|
| 👤 Pemilik toko | Memantau penjualan, laba, stok, dan kasbon, serta mengambil keputusan belanja |
| 🏭 Admin gudang | Mencatat barang masuk, mengecek stok, dan melakukan stok opname |
| 🧑‍💼 Kasir | Melayani pembeli dengan cepat dan tanpa salah hitung |
| 🛍️ Pelanggan | Mendapat pelayanan cepat, struk yang jelas, dan catatan kasbon yang transparan |
| 🚚 Supplier | Pembayaran dan pemesanan yang tertib |

### Ruang Lingkup

| ✅ Termasuk | ❌ Belum termasuk |
|------------|------------------|
| Manajemen barang dan stok | Akuntansi lengkap (jurnal dan neraca) |
| Penjualan di kasir | Penjualan online atau marketplace |
| Pembelian dari supplier | Program loyalitas pelanggan |
| Kasbon dan utang | Manajemen karyawan (absensi, penggajian) |
| Laporan penjualan dan keuangan sederhana | |
| Pengaturan hak akses pengguna | |

### Alur Proses Bisnis

```mermaid
flowchart LR
    A[Pembelian dari supplier] --> B[Barang diterima]
    B --> C[Stok bertambah]
    D[Pembeli datang] --> E[Kasir input transaksi]
    E --> F[Stok berkurang]
    E --> G[Struk dicetak]
    E -->|Kasbon| H[Utang pelanggan tercatat]
    H --> I[Pelunasan]
    C --> J[(Laporan penjualan, stok, dan laba rugi)]
    F --> J
    I --> J
```

### Indikator Keberhasilan

Angka di bawah ini adalah target awal yang bisa disesuaikan dengan kondisi toko.

| Indikator | Target |
|-----------|--------|
| Selisih stok sistem dengan stok fisik saat stok opname | Di bawah 2% |
| Waktu melayani satu transaksi di kasir | Lebih singkat dibanding pencatatan manual |
| Kasbon yang lewat jatuh tempo | Berkurang dan selalu terpantau |
| Waktu menyusun laporan penjualan bulanan | Dari hitungan hari menjadi beberapa menit |
| Barang kedaluwarsa atau rusak karena menumpuk | Berkurang dibanding sebelumnya |

<details>
<summary><b>Asumsi, batasan, dan risiko</b> (klik untuk membuka)</summary>

#### Asumsi dan Batasan

- Toko memiliki minimal satu komputer atau laptop untuk kasir, dan sebaiknya printer struk serta pemindai barcode.
- Operasional toko tetap bisa berjalan dengan koneksi internet terbatas, jadi aplikasi sebaiknya dipasang di jaringan lokal toko.
- Pemilik dan karyawan bersedia berpindah dari pencatatan manual ke sistem, termasuk disiplin mencatat setiap barang masuk dan keluar.
- Data barang awal (nama, harga, stok) harus diinput di awal pemakaian, dan ini butuh waktu.

#### Risiko

| Risiko | Cara Mengatasi |
|--------|----------------|
| Karyawan sulit beradaptasi | Antarmuka dibuat sederhana, disertai pelatihan singkat |
| Data awal tidak lengkap atau salah | Lakukan stok opname sebelum mulai memakai sistem |
| Listrik atau internet mati saat jam ramai | Jalankan di jaringan lokal, siapkan mode offline untuk kasir |
| Data hilang karena kerusakan perangkat | Backup database terjadwal ke tempat terpisah |
| Pencatatan tidak disiplin sehingga stok kembali tidak akurat | Wajibkan semua barang masuk dan keluar lewat sistem, lakukan stok opname berkala |

</details>

---

## 🧰 Teknologi

| Bagian | Yang dipakai |
|--------|--------------|
| Backend | PHP 8.2 dan Laravel 11 |
| Database | MySQL 8 (atau MariaDB 10.6+) |
| Tampilan | Blade, Tailwind CSS, Alpine.js |
| Laporan | DomPDF dan Laravel Excel |

## 📋 Yang Perlu Disiapkan

- PHP 8.2 atau lebih baru
- Composer
- Node.js 18 atau lebih baru
- MySQL atau MariaDB
- Git

---

## 🚀 Instalasi

**1. Clone dan pasang dependensi**

```bash
git clone https://github.com/username/sistem-toko-fanfin.git
cd sistem-toko-fanfin

composer install
npm install

cp .env.example .env
php artisan key:generate
```

**2. Siapkan database**

Buat database kosong, misalnya `toko_fanfin`, lalu isi koneksinya di file `.env`:

```env
DB_DATABASE=toko_fanfin
DB_USERNAME=root
DB_PASSWORD=
```

Di file yang sama, isi identitas toko yang akan muncul di struk:

```env
STORE_NAME="Toko Sembako Fanfin"
STORE_ADDRESS="Karangploso, Kabupaten Malang, Jawa Timur"
STORE_PHONE="08123456789"
```

**3. Buat tabel dan akun awal**

```bash
php artisan migrate --seed
```

**4. Jalankan aplikasi**

Buka dua terminal. Di terminal pertama:

```bash
php artisan serve
```

Di terminal kedua:

```bash
npm run dev
```

Lalu buka **http://localhost:8000** di browser. 🎉

---

## 🔑 Akun Awal

| Peran | Email | Password |
|-------|-------|----------|
| Pemilik | pemilik@tokofanfin.test | `password` |
| Admin gudang | gudang@tokofanfin.test | `password` |
| Kasir | kasir@tokofanfin.test | `password` |

> ⚠️ Segera ganti password ketiga akun ini setelah login pertama, terutama kalau aplikasi dipakai di server sungguhan.

---

## 📖 Cara Pakai Singkat

1. **Login** sesuai peran Anda.
2. **Isi data dasar**: kategori dan barang di menu Master Data.
3. **Catat pembelian** dari supplier di menu Pembelian supaya stok terisi.
4. **Layani pembeli** lewat menu Kasir: cari barang, atur jumlah, pilih cara bayar, cetak struk.
5. **Kasbon**: pilih metode kasbon dan nama pelanggannya. Pelunasan dicatat di menu Pelanggan.
6. **Cek laporan** di menu Laporan untuk melihat penjualan dan keuntungan.

---

## 🗂️ Struktur Folder

```
app/Http/Controllers/   controller untuk tiap menu
app/Models/             model database
app/Services/           logika bisnis (stok, kasir, laporan)
database/migrations/    skema tabel
database/seeders/       data awal
resources/views/        tampilan
routes/web.php          daftar rute
tests/                  pengujian otomatis
```

## 🧪 Pengujian

```bash
php artisan test
```

## 🌐 Deploy ke Server

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Pastikan `APP_ENV=production` dan `APP_DEBUG=false` di `.env`. Atur juga backup database secara rutin, karena data stok dan keuangan toko ada di sana.

---

## 🗺️ Rencana ke Depan

- [ ] Notifikasi stok menipis lewat WhatsApp
- [ ] Dukungan beberapa cabang
- [ ] Mode offline untuk kasir
- [ ] Aplikasi mobile untuk memantau stok

## 🤝 Berkontribusi

Saran dan perbaikan sangat diterima. Silakan fork repositori ini, buat branch baru untuk perubahan Anda, lalu kirim pull request. Kalau menemukan bug, buka issue dan jelaskan langkah untuk mengulanginya.

## 📄 Lisensi

Dirilis dengan lisensi MIT. Lihat file `LICENSE` untuk detailnya.

---

<div align="center">

Dibuat dengan ☕ untuk **Toko Sembako Fanfin**, Karangploso, Malang.

</div>
