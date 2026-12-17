# Panduan Pengujian dan Cadangan Data (Tahap 11)

## 1. Tes otomatis

```bash
composer test
```

Menjalankan semua berkas `tests/*_test.php` (270+ pemeriksaan) tanpa internet dan tanpa menyentuh
Google Sheets sungguhan (memakai sheet tiruan di memori). Hasil yang benar: `0 gagal` dan kode keluar 0.
**Jalankan setelah setiap pemasangan patch baru.** Yang diuji: login dan pembatasan percobaan, produk,
inventaris, penjualan (idempotensi, stok tidak negatif, diskon hanya pemilik), pembelian dan
modal rata-rata, bon dan cicilan, pengeluaran, laporan, serta cadangan.

Tes otomatis TIDAK menguji: koneksi Google Sheets asli, tampilan di HP, printer nota, dan Chart.js.
Karena itu perlu daftar uji manual di bawah.

## 2. Pemeriksaan data

```bash
composer check          # = php scripts/check_sales_integrity.php
```

Hanya membaca. Melaporkan transaksi setengah tersimpan, stok yang tidak cocok dengan riwayat
pergerakan, status bon yang tidak sinkron, dan pembayaran melebihi total.
Jalankan **tiap minggu** dan setiap kali ada gangguan internet/listrik saat jam ramai.

## 3. Uji manual sebelum toko dipakai sungguhan

Lakukan di data percobaan (salin Google Sheet, jangan di data asli). Centang satu per satu.

**Akun dan hak akses**
- [ ] Login pemilik dan kasir berhasil; kata sandi salah 5 kali menahan login 15 menit.
- [ ] Kasir TIDAK melihat menu Pembelian, Pemasok, Pelanggan, Pengeluaran, Laporan, Inventaris.
- [ ] Kasir membuka alamat `/reports` langsung di browser: ditolak (403).
- [ ] Keluar (logout) lalu tombol Back browser: tidak bisa melihat halaman terlindungi.

**Kasir (di laptop kasir)**
- [ ] Jual 3 barang, bayar tunai, kembalian benar; nota tercetak rapi; stok berkurang.
- [ ] Jual pecahan (mis. 0,5 kg) pada barang yang mengizinkan desimal; barang lain menolak desimal.
- [ ] Coba jual melebihi stok: ditolak dengan pesan jelas.
- [ ] Klik "Bayar" dua kali cepat: hanya satu transaksi.
- [ ] Cabut internet saat menekan Bayar: muncul pesan, TIDAK ada nota palsu; sambungkan lagi lalu coba lagi: tidak ganda.
- [ ] Muat ulang halaman di tengah transaksi: keranjang tetap ada.
- [ ] Bon: pilih pelanggan, uang muka sebagian, nota menampilkan sisa utang.

**Pemilik (di HP)**
- [ ] Dashboard terbuka dan angkanya masuk akal; menu bisa di-scroll ke samping.
- [ ] Catat pembelian: stok bertambah, harga modal rata-rata berubah sesuai perhitungan.
- [ ] Catat cicilan bon sampai lunas; bon pindah ke tab "Lunas".
- [ ] Catat pengeluaran; laporan hari ini: laba bersih = laba kotor - pengeluaran.
- [ ] Hitung manual 3 transaksi dengan kalkulator, cocokkan dengan Laporan.

**Gangguan**
- [ ] Matikan internet laptop kasir: halaman memberi pesan yang jelas, bukan layar putih.
- [ ] Setelah tes, jalankan `composer check`: tidak ada masalah.

## 4. Cadangan data

```bash
composer backup                         # atau: php scripts/backup_sheets.php --keep=14
```

Hasil: `storage/backups/YYYYmmdd-HHMMSS/` berisi satu CSV per sheet + `manifest.json` (jumlah baris),
dan berkas `.zip`-nya. 14 cadangan terbaru disimpan, sisanya dihapus otomatis.
Cadangan berisi **data pelanggan dan hash kata sandi**: jangan dikirim lewat chat/email umum, jangan
masuk ke Git (sudah diabaikan `.gitignore`).

**Salin ke tempat lain** (flashdisk atau Google Drive pribadi) minimal seminggu sekali.
Cadangan yang hanya ada di komputer yang sama ikut hilang bila komputernya rusak.

### Jadwal otomatis harian (Linux, jam 22.00 setelah toko tutup)

```bash
crontab -e
# tambahkan satu baris (sesuaikan lokasi proyek):
0 22 * * * cd /opt/lampp/htdocs/tokofanfin && php scripts/backup_sheets.php >> storage/logs/backup.log 2>&1
```

Cek `storage/logs/backup.log`: tiap malam harus ada baris `[OK]`. Baris `[GAGAL]` berarti
cadangan malam itu tidak terbentuk (biasanya internet putus); jalankan ulang manual.

### Cara memulihkan (bila data di Google Sheets rusak/terhapus)

Google Sheets sendiri punya riwayat versi: **File > Riwayat versi > Lihat riwayat versi** (coba ini dulu,
paling cepat). Bila perlu dari cadangan CSV:
1. Hentikan pemakaian kasir (agar tidak ada transaksi baru).
2. Buka Google Sheet, pilih sheet yang rusak, **File > Impor > Unggah** CSV-nya,
   pilih **Ganti lembar saat ini**, hapus centang "Ubah teks menjadi angka, tanggal, dan rumus".
3. Pastikan baris pertama (header) tetap sama.
4. Jalankan `composer check` dan `php scripts/test_sheets.php`.
5. Transaksi yang terjadi setelah waktu cadangan harus dicatat ulang manual; periksa lewat Riwayat Transaksi.

Latih langkah ini SEKALI di salinan Google Sheet sebelum benar-benar butuh.

## 5. Keamanan: periksa sekali sebelum go-live

- [ ] `.env` dan folder `storage/credentials/` tidak bisa dibuka dari browser
      (coba `http://alamat-anda/.env` dan `/storage/credentials/`: harus 404/403).
- [ ] Document root web = folder `public/` saja.
- [ ] File kunci service account izin `600` dan tidak ada di Git/zip yang dibagikan.
- [ ] Google Sheet hanya dibagikan ke email service account (Editor) dan akun keluarga.
- [ ] Kata sandi pemilik dan kasir berbeda, panjang, tidak dipakai di tempat lain.
- [ ] Akun kasir yang tidak dipakai lagi dinonaktifkan.

## 6. Batasan yang diketahui

- Pembatalan transaksi dan pembelian belum ada (koreksi stok lewat Inventaris > Sesuaikan).
- Satu toko, satu kasir aktif pada satu waktu paling nyaman; beberapa kasir bersamaan aman
  (ada kunci), tetapi kecepatan mengikuti Google Sheets (sekitar 1-3 detik per transaksi).
- Laporan membaca seluruh transaksi; bila data sangat besar (puluhan ribu baris) akan melambat.
