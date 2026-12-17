# Sistem Manajemen Toko Sembako Fanfin

Aplikasi web sederhana untuk membantu mengelola Toko Sembako Fanfin di Karangploso, Kabupaten Malang, Jawa Timur, dalam kegiatan sehari-hari: mencatat stok barang, melayani penjualan di kasir, mencatat pembelian dari supplier, mengurus kasbon pelanggan, dan melihat laporan penjualan.

Aplikasi ini dibuat untuk menggantikan pencatatan manual dengan sistem yang lebih rapi, tanpa membuat cara kerja toko jadi ribet.

## Business Understanding

### Latar Belakang

Toko sembako punya ciri khas yang membuat pengelolaannya cukup merepotkan. Jumlah jenis barangnya banyak, margin per barang tipis, harga beli sering berubah mengikuti pasar, dan transaksinya terjadi berulang kali sepanjang hari. Barang yang sama bisa dijual eceran maupun grosir, dengan satuan yang berbeda-beda (misalnya beras dibeli per karung 25 kg tapi dijual per kilo). Selain itu, banyak pelanggan langganan yang membeli secara kasbon.

Kalau semua itu dicatat manual di buku tulis atau Excel, cara ini jalan selama toko masih kecil, tapi makin lama makin sulit dipercaya datanya.

Toko Fanfin berlokasi di Karangploso, Kabupaten Malang, dan melayani kebutuhan pokok warga sekitar. Seiring bertambahnya jumlah barang dan pelanggan, pemilik membutuhkan sistem yang bisa menjaga stok tetap akurat, mencatat kasbon dengan rapi, dan menunjukkan keuntungan toko yang sebenarnya.

### Masalah yang Ingin Diselesaikan

- **Stok tidak akurat.** Jumlah barang di rak sering berbeda dengan catatan. Akibatnya barang laris kehabisan tanpa disadari, sementara barang lain menumpuk di gudang sampai kedaluwarsa.
- **Harga jual tidak konsisten.** Harga beli naik, tapi harga jual lupa disesuaikan, sehingga untung tipis atau bahkan rugi tanpa terasa.
- **Kasbon sulit dilacak.** Utang pelanggan tercecer di beberapa catatan, jatuh tempo terlewat, dan penagihan jadi tidak teratur.
- **Utang ke supplier tidak terpantau.** Tagihan yang jatuh tempo bisa terlewat dan merusak hubungan dengan supplier.
- **Pemilik tidak tahu untung rugi sebenarnya.** Omzet terlihat ramai, tapi laba bersih baru ketahuan setelah menghitung manual dalam waktu lama, itu pun belum tentu tepat.
- **Antrean kasir lambat.** Menghitung belanjaan secara manual memakan waktu dan rawan salah hitung.
- **Rawan selisih dan kecurangan.** Tanpa jejak catatan yang jelas, sulit mengetahui di mana barang atau uang hilang.

### Tujuan Bisnis

1. Membuat data stok selalu sesuai dengan kondisi sebenarnya di toko.
2. Mempercepat dan merapikan proses transaksi di kasir.
3. Mengendalikan kasbon pelanggan dan utang ke supplier.
4. Memberi pemilik gambaran laba rugi yang jelas dan bisa dilihat kapan saja.
5. Mengurangi kerugian akibat barang kehabisan, menumpuk, atau kedaluwarsa.

### Pihak yang Terlibat

| Pihak | Kepentingan |
|-------|-------------|
| Pemilik toko | Memantau penjualan, laba, stok, dan kasbon, serta mengambil keputusan belanja |
| Admin gudang | Mencatat barang masuk, mengecek stok, dan melakukan stok opname |
| Kasir | Melayani pembeli dengan cepat dan tanpa salah hitung |
| Pelanggan | Mendapat pelayanan cepat, struk yang jelas, dan catatan kasbon yang transparan |
| Supplier | Pembayaran dan pemesanan yang tertib |

### Ruang Lingkup

**Termasuk dalam sistem:** manajemen barang dan stok, penjualan di kasir, pembelian dari supplier, kasbon dan utang, laporan penjualan serta keuangan sederhana, dan pengaturan hak akses pengguna.

**Belum termasuk:** akuntansi lengkap (jurnal dan neraca), penjualan online atau marketplace, program loyalitas pelanggan, dan manajemen karyawan seperti absensi dan penggajian.

### Alur Proses Bisnis

```
Pembelian dari supplier -> Barang diterima -> Stok bertambah
                                                  |
Pembeli datang -> Kasir input transaksi -> Stok berkurang -> Struk dicetak
                          |
                  (jika kasbon) -> Utang pelanggan tercatat -> Pelunasan

Seluruh transaksi -> Laporan penjualan, stok, dan laba rugi
```

### Indikator Keberhasilan

Sistem dianggap berhasil kalau setelah dipakai beberapa bulan, hal-hal berikut tercapai. Angkanya berupa target awal yang bisa disesuaikan dengan kondisi toko masing-masing.

| Indikator | Target |
|-----------|--------|
| Selisih stok sistem dengan stok fisik saat stok opname | Di bawah 2% |
| Waktu melayani satu transaksi di kasir | Lebih singkat dibanding pencatatan manual |
| Kasbon yang lewat jatuh tempo | Berkurang dan selalu terpantau |
| Waktu menyusun laporan penjualan bulanan | Dari hitungan hari menjadi beberapa menit |
| Barang yang kedaluwarsa atau rusak karena menumpuk | Berkurang dibanding sebelumnya |

### Asumsi dan Batasan

- Toko memiliki minimal satu komputer atau laptop untuk kasir, dan sebaiknya printer struk serta pemindai barcode.
- Operasional toko dasarnya masih bisa berjalan dengan koneksi internet yang terbatas, jadi aplikasi sebaiknya dipasang di jaringan lokal toko.
- Pemilik dan karyawan bersedia mengubah kebiasaan dari pencatatan manual ke sistem, termasuk disiplin mencatat setiap barang masuk dan keluar.
- Data barang awal (nama, harga, stok) harus diinput di awal pemakaian, dan ini butuh waktu.

### Risiko

| Risiko | Cara Mengatasi |
|--------|----------------|
| Karyawan sulit beradaptasi | Antarmuka dibuat sederhana, disertai pelatihan singkat |
| Data awal tidak lengkap atau salah | Lakukan stok opname sebelum mulai memakai sistem |
| Listrik atau internet mati saat jam ramai | Jalankan di jaringan lokal, siapkan mode offline untuk kasir |
| Data hilang karena kerusakan perangkat | Backup database terjadwal ke tempat terpisah |
| Pencatatan tidak disiplin, sehingga stok kembali tidak akurat | Wajibkan semua barang masuk dan keluar lewat sistem, lakukan stok opname berkala |

## Fitur

- **Data barang dan stok**: catat barang beserta kategori, satuan (kg, liter, pcs, karung), harga eceran dan grosir. Sistem memberi tahu kalau stok menipis atau barang mendekati kedaluwarsa.
- **Kasir**: input transaksi dengan cepat lewat pencarian nama atau scan barcode, mendukung pembayaran tunai, transfer, QRIS, dan kasbon, lalu cetak struk.
- **Pembelian dan supplier**: catat barang masuk dari supplier. Stok bertambah otomatis, dan utang ke supplier tercatat lengkap dengan jatuh temponya.
- **Pelanggan dan kasbon**: simpan data pelanggan langganan, catat utang mereka, dan catat saat mereka melunasi.
- **Laporan**: penjualan harian dan bulanan, laba rugi, nilai persediaan, serta barang paling laris. Bisa diekspor ke PDF dan Excel.
- **Hak akses**: ada tiga peran (pemilik, admin gudang, kasir) dengan akses yang berbeda-beda.

## Teknologi

Proyek ini dibangun dengan:

- PHP 8.2 dan Laravel 11
- MySQL 8 (atau MariaDB 10.6+)
- Blade, Tailwind CSS, dan Alpine.js untuk tampilan

## Yang Perlu Disiapkan

Sebelum mulai, pastikan di komputer Anda sudah terpasang:

- PHP 8.2 atau lebih baru
- Composer
- Node.js 18 atau lebih baru
- MySQL atau MariaDB
- Git

## Cara Instalasi

Clone repositori ini, lalu pasang dependensinya:

```bash
git clone https://github.com/username/sistem-toko-fanfin.git
cd sistem-toko-fanfin

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Buat database kosong, misalnya dengan nama `toko_fanfin`, lalu isi pengaturan koneksinya di file `.env`:

```env
DB_DATABASE=toko_fanfin
DB_USERNAME=root
DB_PASSWORD=
```

Di file yang sama, Anda juga bisa mengisi identitas toko yang nantinya muncul di struk:

```env
STORE_NAME="Toko Sembako Fanfin"
STORE_ADDRESS="Karangploso, Kabupaten Malang, Jawa Timur"
STORE_PHONE="08123456789"
```

Setelah itu jalankan migrasi dan seeder untuk membuat tabel serta akun awal:

```bash
php artisan migrate --seed
```

## Menjalankan Aplikasi

Buka dua terminal. Di terminal pertama jalankan server:

```bash
php artisan serve
```

Di terminal kedua jalankan build aset frontend:

```bash
npm run dev
```

Lalu buka `http://localhost:8000` di browser.

## Akun Awal

Seeder membuat tiga akun untuk mencoba aplikasi:

| Peran        | Email                      | Password   |
|--------------|----------------------------|------------|
| Pemilik      | pemilik@tokofanfin.test   | `password` |
| Admin gudang | gudang@tokofanfin.test    | `password` |
| Kasir        | kasir@tokofanfin.test     | `password` |

Segera ganti password ketiga akun ini setelah login pertama, terutama kalau aplikasi dipakai di server sungguhan.

## Cara Pakai Singkat

1. Login sesuai peran Anda.
2. Isi dulu kategori dan data barang di menu Master Data.
3. Catat pembelian dari supplier di menu Pembelian supaya stok terisi.
4. Pakai menu Kasir untuk melayani pembeli: cari barang, atur jumlah, pilih cara bayar, lalu cetak struk.
5. Kalau ada pembeli yang berutang, pilih kasbon dan pilih nama pelanggannya. Pelunasan dicatat di menu Pelanggan.
6. Lihat ringkasan penjualan dan keuntungan di menu Laporan.

## Struktur Folder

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

## Pengujian

```bash
php artisan test
```

## Deploy ke Server

Untuk produksi, build aset dan cache konfigurasinya:

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Pastikan `APP_ENV=production` dan `APP_DEBUG=false` di `.env`. Disarankan juga mengatur backup database secara rutin, karena data stok dan keuangan toko ada di sana.

## Rencana ke Depan

- Notifikasi stok menipis lewat WhatsApp
- Dukungan beberapa cabang
- Mode offline untuk kasir
- Aplikasi mobile untuk memantau stok

## Berkontribusi

Saran dan perbaikan sangat diterima. Silakan fork repositori ini, buat branch baru untuk perubahan Anda, lalu kirim pull request. Kalau menemukan bug, buka issue dan jelaskan langkah untuk mengulangnya.

## Lisensi

Dirilis dengan lisensi MIT. Lihat file `LICENSE` untuk detailnya.
