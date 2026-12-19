# Panduan Instalasi SIM-BangUM

Panduan ini menjelaskan cara menjalankan SIM-BangUM di laptop Windows, mulai dari laptop kosong sampai aplikasinya bisa dibuka dan sudah berisi data contoh.

Ikuti urutannya dari atas. Kalau ada langkah yang gagal, lihat [Kalau Ada Masalah](#kalau-ada-masalah) sebelum melanjutkan.

**Ringkasan untuk yang sudah terbiasa:**

```bash
git clone --single-branch https://github.com/Fbi-Boy/Sim-BangUM.git
cd Sim-BangUM
composer install
cp .env.example .env
php artisan key:generate
# buat database kosong bernama sim_bangum, lalu:
php artisan migrate:fresh --seed
php artisan serve
```

---

## 1. Siapkan Aplikasi Pendukung

| Aplikasi | Versi | Kegunaan |
|---|---|---|
| PHP | **8.4.1 atau lebih baru** | Menjalankan aplikasi |
| MySQL | 8.0 atau lebih baru | Menyimpan data |
| Composer | 2 | Mengunduh paket PHP |
| Git | Versi apa saja | Mengunduh kode dari GitHub |

Node.js dan npm **tidak diperlukan** untuk menjalankan aplikasi ini.

### Pasang Laragon

Cara termudah di Windows adalah Laragon, karena PHP, MySQL, Composer, dan Git biasanya sudah termasuk.

1. Unduh dan pasang Laragon dari https://laragon.org/download/.
2. Buka Laragon, lalu klik **Start All**.
3. Klik tombol **Terminal** di Laragon. Semua perintah di panduan ini dijalankan di terminal itu.

### Periksa versinya

```bash
php -v
composer --version
git --version
mysql --version
```

Hasil `php -v` harus menunjukkan **8.4.1 atau lebih baru**. Kalau masih 8.1, 8.2, atau 8.3, ganti dulu:

1. Unduh PHP 8.4 untuk Windows dari https://windows.php.net/download/. Pilih **VS17 x64 Thread Safe** dalam bentuk zip.
2. Ekstrak ke folder baru di dalam `C:\laragon\bin\php\`, misalnya `C:\laragon\bin\php\php-8.4`.
3. Di Laragon, klik kanan lalu pilih **PHP → Version**, dan pilih versi 8.4 tadi.
4. Tutup terminal, buka lagi, lalu ulangi `php -v`.

Kalau perintah `composer` atau `git` tidak dikenali, pasang dari https://getcomposer.org/download/ dan https://git-scm.com/downloads.

### Aktifkan ekstensi PHP

Jalankan:

```bash
php -m
```

Pastikan nama berikut ada di daftar: `curl`, `fileinfo`, `mbstring`, `openssl`, dan `pdo_mysql`.

Kalau ada yang belum muncul, jalankan `php --ini` untuk melihat lokasi `php.ini`. Buka file itu, lalu hapus tanda `;` di depan baris ekstensinya. Contoh:

```ini
extension=pdo_mysql
```

Simpan, lalu buka terminal baru.

## 2. Unduh Kode Aplikasi

```bash
cd C:/laragon/www
git clone --single-branch https://github.com/Fbi-Boy/Sim-BangUM.git
cd Sim-BangUM
```

Semua perintah berikutnya dijalankan dari dalam folder `Sim-BangUM`.

## 3. Pasang Paket PHP

```bash
composer install
```

Tunggu sampai selesai. Prosesnya membutuhkan internet dan bisa memakan waktu beberapa menit.

## 4. Siapkan File Pengaturan

Salin file contoh menjadi `.env`:

```bash
cp .env.example .env
```

Di Command Prompt (CMD), pakai `copy .env.example .env`.

Lalu buat kunci aplikasi:

```bash
php artisan key:generate
```

## 5. Buat Database

Pastikan MySQL menyala, lalu buat database **kosong** bernama `sim_bangum`:

```bash
mysql -u root -e "CREATE DATABASE sim_bangum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

Bisa juga lewat HeidiSQL (tombol **Database** di Laragon) atau phpMyAdmin.

Pengaturan bawaan di `.env` sudah cocok untuk Laragon:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sim_bangum
DB_USERNAME=root
DB_PASSWORD=
```

Kalau nama database atau password MySQL kamu berbeda, ubah di file `.env`. `DB_CONNECTION` harus tetap `mysql`.

## 6. Isi Database

```bash
php artisan migrate:fresh --seed
```

Perintah ini membuat semua tabel dan mengisinya dengan data contoh. Prosesnya sekitar 1 sampai 2 menit. Tunggu sampai terminal kembali siap dipakai.

> **Perhatian:** `migrate:fresh` menghapus seluruh isi database yang tertulis di `.env`. Jangan dijalankan pada database yang datanya masih dibutuhkan.

## 7. Jalankan Aplikasi

```bash
php artisan serve
```

Buka **http://127.0.0.1:8000** di browser. Biarkan terminalnya tetap terbuka selama aplikasi dipakai. Untuk menghentikannya, tekan `Ctrl + C`.

## 8. Login

Semua akun contoh memakai password yang sama: **`password`**

| Role | Email |
|---|---|
| Super Admin | `admin@sim-bu.local` |
| Kepala Bagian | `kaban@sim-bu.local` |
| Kasubbag | `kasubbag@sim-bu.local` |
| Pegawai | `budi.santoso@sim-bu.local` |
| Admin Persuratan | `admin.persuratan@sim-bu.local` |
| Petugas Arsip | `arsip@sim-bu.local` |
| Admin Inventaris | `admin.inventaris@sim-bu.local` |
| Pengurus BMD | `bmd@sim-bu.local` |
| Admin Kendaraan | `admin.kendaraan@sim-bu.local` |
| Pengemudi | `pengemudi@sim-bu.local` |
| Bendahara | `retno.wulansari@sim-bu.local` |
| Admin Fasilitas | `admin.fasilitas@sim-bu.local` |
| Admin Protokol | `admin.protokol@sim-bu.local` |
| Admin Perjalanan Dinas | `admin.travel@sim-bu.local` |
| Auditor | `auditor@sim-bu.local` |

Setiap role punya dashboard dan menu yang berbeda. Akun dan password ini hanya untuk latihan, jangan dipakai di server sungguhan.

---

## Data Contoh

Data contohnya dibagi per menu di folder `database/seeders`:

| Menu | File | Isinya |
|---|---|---|
| Akun dan role | `DemoSeeder`, `ExtraUsersSeeder`, `RoleAccountsSeeder`, `BiodataSeeder` | Akun untuk 15 role beserta biodatanya |
| Unit kerja | `OrganisasiSeeder` | Unit, jabatan, dan penempatan pegawai |
| Persuratan | `PersuratanSeeder` | Lampiran PDF dan contoh disposisi yang dikembalikan atau dibatalkan |
| Arsip | `ArsipSeeder` | Klasifikasi dan arsip dengan semua status |
| Inventaris | `InventarisSeeder`, `StokOpnameSeeder` | Aset, item ATK, dan kartu stok |
| BMD | `BmdSeeder` | Barang dari 9 golongan beserta riwayatnya |
| Kendaraan | `KendaraanSeeder`, `VehicleDummySeeder` | Kendaraan dinas serta biaya BBM, servis, dan pajak setahun |
| Fasilitas | `FasilitasSeeder`, `RoomScheduleSeeder` | Ruangan dan jadwal pemakaiannya |
| Pengajuan dan Keuangan | `PengajuanSeeder` | Pengajuan yang ditolak, dibatalkan, dan ganti uang pribadi |
| Keamanan Siber | `KeamananSeeder` | Kejadian mencurigakan dan alamat IP yang diblokir |
| Audit Log | `AuditLogSeeder` | Jejak aktivitas 30 hari terakhir |
| Kegiatan harian di semua menu | `DailyActivitySeeder` | Surat, disposisi, kegiatan, perjalanan, peminjaman, dan pembayaran dari 30 hari lalu sampai akhir bulan depan |

**Mengulang dari awal.** Semua isi database dihapus, lalu diisi ulang:

```bash
php artisan migrate:fresh --seed
```

**Menambah data sampai bulan depan.** Data yang sudah ada tidak dihapus:

```bash
php artisan db:seed
```

## Kalau Ada Masalah

| Pesan atau gejala | Penyebab | Solusi |
|---|---|---|
| `php is not recognized` | Terminal tidak menemukan PHP | Pakai tombol **Terminal** di Laragon. |
| `Your php version ... does not satisfy that requirement` | PHP di bawah 8.4.1 | Ganti versi PHP seperti di [langkah 1](#periksa-versinya). |
| `could not find driver (Connection: sqlite ...)` | `DB_CONNECTION` di `.env` masih `sqlite` | Ubah menjadi `DB_CONNECTION=mysql`. |
| `could not find driver (Connection: mysql ...)` | Ekstensi `pdo_mysql` belum aktif | Aktifkan di `php.ini`, lalu buka terminal baru. |
| `Connection refused` atau `No connection could be made` | MySQL belum menyala | Klik **Start All** di Laragon. |
| `Unknown database 'sim_bangum'` | Database belum dibuat | Ulangi [langkah 5](#5-buat-database). |
| `Access denied for user 'root'` | Password MySQL berbeda | Isi `DB_PASSWORD` di `.env`. |
| `No application encryption key has been specified` | Kunci aplikasi belum dibuat | Jalankan `php artisan key:generate`. |
| `Duplicate entry ...` saat mengisi data | Sisa data dari versi lama | Jalankan `php artisan migrate:fresh --seed`. |
| Perubahan `.env` tidak terbaca | Pengaturan lama masih tersimpan | Jalankan `php artisan config:clear`, lalu ulangi `php artisan serve`. |
| Halaman yang terbuka milik proyek lain | Port 8000 sudah dipakai | Matikan server yang lama, atau jalankan `php artisan serve --port=8001` lalu buka http://127.0.0.1:8001. |
| `Email atau password salah.` pada akun contoh | Data contoh belum terisi | Jalankan `php artisan migrate:fresh --seed`. |

## Mengambil Pembaruan Terbaru

```bash
git pull
composer install
php artisan migrate
```

---

Penjelasan fitur dan modulnya ada di [README.md](README.md).
