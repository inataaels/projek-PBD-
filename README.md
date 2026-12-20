# BukuKita

BukuKita adalah aplikasi web untuk mengelola persediaan dan penjualan toko buku. Petugas gudang bisa mencatat pesanan ke vendor dan menerima barang secara bertahap. Kasir bisa menjual barang yang tersedia, sementara admin memantau omzet dan stok dari dashboard.

**[Instalasi](#instalasi-lokal) · [Akun demo](#akun-demo-dan-hak-akses) · [Contoh transaksi](#contoh-transaksi) · [Pemecahan masalah](#pemecahan-masalah)**

## Fitur

- **Dashboard** menampilkan jumlah barang, vendor, pengadaan, penjualan, total omzet, dan stok terkini.
- **Data master** mencakup barang, satuan, vendor, margin penjualan, pengguna, dan peran.
- **Pengadaan dan penerimaan** mencatat pesanan ke vendor, jumlah yang sudah diterima, dan sisa pesanan.
- **Penjualan** memeriksa ketersediaan stok dan menghitung harga jual berdasarkan margin aktif yang dipilih kasir.
- **Retur** mencatat barang yang dikembalikan ke vendor berdasarkan transaksi penerimaan.
- **Kartu stok** menampilkan hingga 300 pergerakan terbaru beserta tanggal, referensi transaksi, jumlah masuk, jumlah keluar, dan saldo. Riwayat bisa difilter per barang.

## Instalasi lokal

Gunakan XAMPP untuk Windows dengan Apache, PHP 8.1 atau lebih baru, ekstensi MySQLi dengan mysqlnd, dan MariaDB. Contoh berikut menggunakan XAMPP di `C:\xampp` dan Apache pada port 80.

### 1. Siapkan folder proyek

Jika proyek sudah ada di `C:\xampp\htdocs\bukukita`, lanjutkan ke langkah 2. Untuk instalasi baru, jalankan perintah berikut di PowerShell.

```powershell
Set-Location C:\xampp\htdocs
git clone https://github.com/inataaels/projek-PBD-.git bukukita
```

Jika mengunduh ZIP, ekstrak dan ubah nama folder menjadi `bukukita`. Pastikan `index.php` berada langsung di `C:\xampp\htdocs\bukukita`.

### 2. Jalankan layanan dan siapkan database

Buka **XAMPP Control Panel** dan klik **Start** pada **Apache** dan **MySQL**. Tunggu hingga keduanya berstatus *Running*.

> [!WARNING]
> Skrip [BukuKita.sql](database/BukuKita.sql) menjalankan `DROP DATABASE IF EXISTS BukuKita`. Impor ulang akan menghapus seluruh data BukuKita yang sudah ada, termasuk akun dan riwayat transaksi. Jika aplikasi sudah berjalan dengan database lama, lewati impor. Cadangkan data sebelum melakukan instalasi ulang.

Untuk instalasi baru, buka [phpMyAdmin](http://localhost/phpmyadmin/), pilih **Import** di halaman utama, lalu pilih `database/BukuKita.sql` dan klik **Import** atau **Go**. Skrip membuat database, tabel, data contoh, view, fungsi, prosedur, dan trigger.

### 3. Periksa konfigurasi

| Berkas | Pengaturan |
| --- | --- |
| [config/database.php](config/database.php) | Konfigurasi lokal bawaan menggunakan host `localhost`, pengguna `root`, kata sandi kosong, dan database `bukukita`. Sesuaikan dengan instalasi MySQL setempat. |
| [config/layout.php](config/layout.php) | Nilai `BASE_URL` adalah `/bukukita/`. Jika nama folder berubah, sesuaikan nilai ini beserta garis miring di awal dan akhir. |

### 4. Buka aplikasi

Akses **[halaman login BukuKita](http://localhost/bukukita/auth/halaman_login.php)** dan masuk dengan salah satu akun demo. Setelah login berhasil, aplikasi akan membuka dashboard.

## Akun demo dan hak akses

Akun berikut tersedia setelah impor data contoh. Gunakan hanya di lingkungan lokal. Ganti kata sandi contoh sebelum menggunakan data nyata.

| Peran | Username | Kata sandi | Menu yang tersedia |
| --- | --- | --- | --- |
| Admin | `admin_bukukita` | `admin01` | Seluruh menu |
| Kasir | `kasir01` | `kasir01` | Dashboard, penjualan, detail penjualan, dan kartu stok |
| Gudang | `gudang01` | `gudang01` | Dashboard, barang, pengadaan, penerimaan, retur, detail transaksi terkait, dan kartu stok |

## Contoh transaksi

Gunakan akun **Admin** agar seluruh langkah bisa dicoba dalam satu sesi. Pilih barang aktif dengan stok awal nol.

| Langkah | Tindakan | Stok setelah transaksi |
| --- | --- | ---: |
| 1 | Buat pengadaan 10 unit dari vendor. | 0 |
| 2 | Catat penerimaan pertama sebanyak 6 unit. | 6 |
| 3 | Terima 4 unit sisanya pada pengadaan yang sama. | 10 |
| 4 | Jual 3 unit dengan memilih margin aktif. | 7 |
| 5 | Retur 1 unit ke vendor dari penerimaan pertama. | 6 |

Buka **Kartu Stok** dan pilih barang tersebut. Hasil yang diharapkan adalah dua transaksi masuk dan dua transaksi keluar dengan saldo akhir **6 unit**. Pengadaan baru menambah stok ketika barang diterima.

## Implementasi basis data

Logika transaksi dibagi antara PHP dan [skrip SQL](database/BukuKita.sql). PHP mengelompokkan perubahan dalam transaksi sehingga kegagalan saat menyimpan detail dapat membatalkan seluruh transaksi.

| Komponen | Contoh penggunaan |
| --- | --- |
| View | `view_barang_aktif` menyajikan barang aktif dan `viewkartu_stok` menyajikan riwayat persediaan. |
| Function | `fn_harga_jual` menghitung harga jual berdasarkan harga barang dan margin pada transaksi penjualan. |
| Stored procedure | `sp_detail_penjualan` memeriksa stok, menyimpan detail, lalu menghitung subtotal, PPN, dan total. |
| Trigger | `ai_detail_penerimaan`, `ai_detail_penjualan`, dan `ai_detail_retur` mencatat perubahan saldo pada tabel `kartu_stok`. |

Sebagai contoh, harga beli Rp20.000 dengan margin 25% menghasilkan harga jual Rp25.000 per unit. Untuk 2 unit, subtotalnya Rp50.000. Dengan PPN 11% sesuai konfigurasi aplikasi, totalnya **Rp55.500**.

## Struktur proyek

```text
bukukita/
├── assets/           # CSS dan JavaScript
├── auth/             # Login dan logout
├── config/           # Koneksi database, hak akses, tampilan, dan fungsi CRUD
├── data_master/      # Barang, satuan, vendor, margin, pengguna, dan peran
├── data_transaksi/   # Pengadaan, penerimaan, penjualan, retur, dan detail
├── database/         # BukuKita.sql dan data contoh di dalamnya
├── laporan/          # Kartu stok
└── index.php         # Dashboard
```

## Pemecahan masalah

| Gejala | Yang perlu diperiksa |
| --- | --- |
| Halaman login menampilkan **404 Not Found** | Gunakan alamat `/bukukita/auth/halaman_login.php`. Periksa nama folder di `htdocs` dan nilai `BASE_URL`. |
| Koneksi database ditolak (*connection refused*) | Pastikan MySQL tetap berjalan di XAMPP. Jika berhenti sendiri, buka **Logs** pada baris MySQL. Cocokkan port MySQL dengan port MySQLi di PHP. Port bawaan adalah `3306`. |
| Muncul **Unknown database** | Periksa nama database di phpMyAdmin dan `config/database.php`. Ikuti petunjuk impor hanya untuk instalasi baru. |
| Penjualan ditolak karena stok tidak mencukupi | Periksa saldo di Kartu Stok dan pastikan penerimaan barang sudah dicatat. |
