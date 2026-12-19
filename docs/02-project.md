# Project SIM-BangUM

Gambaran lengkap project: tujuan, pengguna, kebutuhan, alur, dan database.

**Isi**

1. [Tentang project](#1-tentang-project)
2. [Teknologi dan bentuk aplikasi](#2-teknologi-dan-bentuk-aplikasi)
3. [Role](#3-role)
4. [User story](#4-user-story)
5. [Hubungan antar modul](#5-hubungan-antar-modul)
6. [Alur dan flowchart](#6-alur-dan-flowchart)
7. [ERD](#7-erd)
8. [Kamus database](#8-kamus-database)
9. [Bagian yang belum dipakai](#9-bagian-yang-belum-dipakai)

---

## 1. Tentang project

SIM-BangUM adalah sistem informasi manajemen untuk Bagian Umum. Pekerjaan yang biasanya tersebar di buku agenda, formulir kertas, dan pesan singkat dipindahkan ke satu aplikasi.

| Masalah | Jawaban di aplikasi |
|---|---|
| Surat sulit dilacak posisinya | Disposisi berjenjang, tiap langkah punya status dan catatan |
| Persetujuan menunggu tanda tangan | Satu inbox untuk semua pengajuan, dengan alasan tertulis |
| Stok dan aset tidak cocok dengan catatan | Stok hanya berubah lewat kartu stok, aset berubah saat diserahkan dan kembali |
| Mobil dan ruangan bentrok | Jadwal diperiksa otomatis sebelum disetujui atau ditugaskan |
| Uang muka lupa dipertanggungjawabkan | Panjar tetap muncul sebagai tugas sampai LPJ-nya diterima |
| Sulit tahu siapa mengubah apa | Audit log mencatat pelaku, waktu, isi lama, dan isi baru |

Beberapa aturannya mengikuti peraturan, dan peraturannya ditulis di kode tempat aturan itu dipakai. Contohnya biaya perjalanan dinas (Perbup Probolinggo 61/2023), standar harga (Perbup 21/2025 jo. 26/2025), dan barang milik daerah (Permendagri 19/2016).

## 2. Teknologi dan bentuk aplikasi

| Bagian | Yang dipakai |
|---|---|
| Bahasa dan kerangka | PHP 8.4, Laravel 13 |
| Tampilan | Blade, CSS, JavaScript biasa, dibangun dengan Vite |
| Database | MySQL |
| Berkas lampiran | Disk `local`, di luar folder publik |
| Pengujian | PHPUnit |

![Susunan aplikasi](gambar/project-arsitektur.png)

*Gambar: Susunan aplikasi.*

Cara memasang ada di [`INSTALL.md`](../INSTALL.md). Penjelasan tiap kotak di atas ada di [materi dasar](pembelajaran/00-dasar.md).

## 3. Role

Ada 15 role. Kodenya ada di [`RoleDashboard::ROLES`](../app/Support/RoleDashboard.php#L42), penjelasannya di [`RoleCatalog::DESCRIPTIONS`](../app/Support/RoleCatalog.php#L10).

| Role | Kode | Modul yang dikelola |
|---|---|---|
| Super Admin | `super_admin` | Semua modul, ditambah akun, role, audit log, keamanan |
| Kepala Bagian | `kepala_bagian` | Semua persetujuan, disposisi pertama, surat keluar |
| Kasubbag | `kasubbag` | Persetujuan selain uang dan perjalanan dinas, meneruskan disposisi |
| Pengemudi | `pengemudi` | Tugas perjalanan dan struk |
| Auditor | `auditor` | Laporan, hanya baca |
| Admin Inventaris | `admin_inventaris` | Aset, peminjaman, ATK |
| Petugas Arsip | `petugas_arsip` | Arsip dan klasifikasi |
| Pengurus BMD | `pengurus_bmd` | Barang milik daerah |
| Admin Kendaraan | `admin_kendaraan` | Kendaraan, penugasan, biaya |
| Bendahara | `bendahara` | Pembayaran dan LPJ |
| Admin Fasilitas | `admin_fasilitas` | Ruangan dan booking |
| Admin Protokol | `admin_protokol` | Kegiatan |
| Admin Perjalanan Dinas | `admin_perjalanan_dinas` | Biaya perjalanan |
| Admin Persuratan | `admin_persuratan` | Surat masuk dan keluar |
| Pegawai | `pegawai` | Pengajuan sendiri dan disposisi |

Pemisahan tugas yang dijaga aplikasi:

- Pemohon tidak bisa menyetujui pengajuannya sendiri.
- Pemeriksa biaya tidak bisa menyetujui biaya yang ia periksa.
- Penyetuju tidak bisa membayar.
- Auditor tidak boleh merangkap role lain, dan bendahara tidak boleh merangkap Kepala Bagian atau Kasubbag.

## 4. User story

### Akun dan keamanan

| Sebagai | Saya ingin | Supaya | Selesai bila |
|---|---|---|---|
| Super Admin | membuat akun dan memilih role-nya | hanya orang yang berwenang yang bisa masuk | Password sementara tampil sekali, dasar pemberian role tersimpan |
| Pegawai baru | mengganti password sementara | hanya saya yang tahu password saya | Aplikasi tertutup sampai password diganti dan profil dilengkapi |
| Super Admin | melihat siapa mengubah data | masalah bisa ditelusuri | Audit log menampilkan pelaku, waktu, isi lama, dan isi baru |
| Super Admin | tahu bila ada percobaan masuk yang mencurigakan | bisa segera memblokirnya | Kejadian muncul di Keamanan Siber beserta saran tindakan |

### Persuratan dan arsip

| Sebagai | Saya ingin | Supaya | Selesai bila |
|---|---|---|---|
| Admin Persuratan | mencatat surat masuk beserta pindaiannya | surat tidak hilang | Nomor agenda terbit dan surat bisa diteruskan |
| Kepala Bagian | memberi disposisi ke beberapa orang sekaligus | pekerjaan terbagi | Tiap penerima punya disposisi sendiri |
| Kasubbag | meneruskan disposisi ke pegawai | pelaksananya tepat | Disposisi saya menunggu sampai hasil pegawai disetujui |
| Pegawai | mengirim hasil dan lampiran | atasan bisa menilai | Status menjadi Menunggu Review |
| Kepala Bagian | mengembalikan hasil yang kurang | hasilnya benar | Penerima melihat alasannya dan bisa mengirim ulang |
| Petugas Arsip | mendaftarkan surat yang sudah tuntas | mudah ditemukan lagi | Kode arsip terbit dan masa simpan terhitung |

### Pengajuan dan pelaksanaan

| Sebagai | Saya ingin | Supaya | Selesai bila |
|---|---|---|---|
| Pegawai | meminjam aset | pekerjaan saya jalan | Aset diserahkan setelah disetujui |
| Pegawai | meminta ATK | kebutuhan kantor terpenuhi | Barang keluar dan stok berkurang |
| Pegawai | membooking ruangan | rapat tidak bentrok | Booking yang bentrok ditolak |
| Pegawai | meminta kendaraan | bisa berangkat tepat waktu | Nama pengemudi dan mobil terlihat |
| Pegawai | mengajukan uang panjar | kegiatan bisa dibiayai | Uang dibayar dan LPJ diterima |
| Pegawai | mengajukan perjalanan dinas | punya surat tugas | Surat tugas terbit dengan biaya yang sudah dihitung |
| Pejabat | memutuskan semua pengajuan di satu tempat | tidak perlu membuka tiap modul | Inbox berisi semua yang menunggu saya |
| Admin Inventaris | mencatat kondisi aset saat kembali | aset rusak tidak dipinjamkan lagi | Aset rusak berat masuk perbaikan |
| Admin Kendaraan | melihat mobil dan pengemudi yang bisa dipakai | penugasan tidak bentrok | Yang tidak bisa dipakai diberi alasan |
| Pengemudi | mencatat km dan kondisi mobil | riwayat mobil jelas | Km mobil diperbarui, mobil bermasalah masuk perawatan |
| Bendahara | membayar yang sudah disetujui | uang keluar sesuai keputusan | Nomor bukti tersimpan |
| Admin Fasilitas | memindahkan booking bila ruangan rusak | acara tetap jalan | Hanya ruangan kosong yang cukup yang bisa dipilih |
| Admin Protokol | menyusun acara, tamu, dan petugas | kegiatan tertib | Petugas melihat tugasnya setelah disetujui |

### Pelaporan

| Sebagai | Saya ingin | Supaya | Selesai bila |
|---|---|---|---|
| Pengurus BMD | laporan BMD per semester | memenuhi kewajiban pelaporan | Saldo awal, tambah, kurang, dan akhir cocok |
| Auditor | membaca laporan semua modul | bisa memeriksa tanpa mengganggu | Laporan terbuka dan bisa diunduh, tanpa tombol ubah |

## 5. Hubungan antar modul

Modul saling memanggil pada titik-titik ini. Tulisan di garis adalah yang berpindah.

![Hubungan antar modul](gambar/project-relasi-modul.png)

*Gambar: Hubungan antar modul.*

| Dari | Ke | Yang terjadi | Kode |
|---|---|---|---|
| Surat masuk | Arsip | Surat berstatus `archived` muncul di daftar siap arsip | [`Archivable::scopeReadyForArchive()`](../app/Models/Concerns/Archivable.php#L17) |
| Surat masuk | Surat keluar | Balasan menyimpan nomor surat asalnya | [`IncomingLetter::replies()`](../app/Models/IncomingLetter.php#L80) |
| Persetujuan | Fasilitas | Kegiatan yang disetujui langsung membuat booking | [`Event::reserveRoom()`](../app/Models/Event.php#L140) |
| Persetujuan | Perjalanan dinas | Surat tugas terbit saat disetujui | [`OfficialTravelRequest::issueAssignment()`](../app/Models/OfficialTravelRequest.php#L184) |
| Perjalanan dinas | Keuangan | Biaya masuk sebagai pengajuan uang yang sudah disetujui | [`OfficialTravelRequest::createCash()`](../app/Models/OfficialTravelRequest.php#L216) |
| Keuangan | Perjalanan dinas | LPJ diterima, perjalanan ikut selesai | [`CashRequestController::syncTravel()`](../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L77) |
| Kendaraan | Keuangan | Biaya yang disetujui masuk daftar bayar | [`VehiclePaymentController::index()`](../app/Http/Controllers/Admin/Keuangan/VehiclePaymentController.php#L17) |
| Protokol | Pegawai | Tugas kegiatan terlihat setelah disetujui | [`EventTask::scopeReleasedTo()`](../app/Models/EventTask.php#L28) |
| Ruangan | BMD | BMD bisa ditempatkan di ruangan yang sama | [`BmdAsset::room()`](../app/Models/BmdAsset.php#L112) |
| Semua modul | Audit log | Setiap perubahan dicatat | [`ActivityLogger::log()`](../app/Support/ActivityLogger.php#L11) |

## 6. Alur dan flowchart

### Persetujuan umum

Dipakai peminjaman aset, ATK, booking, kendaraan, uang, kegiatan, perjalanan dinas, dan biaya kendaraan.

![Yang diperiksa saat pejabat menekan Setujui](gambar/project-persetujuan.png)

*Gambar: Yang diperiksa saat pejabat menekan Setujui.*

### Surat masuk sampai arsip

![Status surat masuk](gambar/project-surat-masuk.png)

*Gambar: Status surat masuk.*

### Uang dan LPJ

![Status pengajuan uang](gambar/project-uang.png)

*Gambar: Status pengajuan uang.*

### Alur modul lain

| Alur | Gambar dan penjelasan |
|---|---|
| Disposisi berjenjang, surat keluar | [02 Persuratan dan disposisi](pembelajaran/02-persuratan-disposisi.md) |
| Masa simpan arsip | [04 Arsip](pembelajaran/04-arsip.md) |
| Peminjaman aset, permintaan ATK | [05 Inventaris](pembelajaran/05-inventaris.md) |
| Penugasan mobil, biaya kendaraan | [07 Kendaraan](pembelajaran/07-kendaraan.md) |
| Booking ruangan | [09 Fasilitas](pembelajaran/09-fasilitas.md) |
| Kegiatan | [10 Protokol](pembelajaran/10-protokol.md) |
| Perjalanan dinas | [11 Perjalanan dinas](pembelajaran/11-perjalanan-dinas.md) |

## 7. ERD

Database punya 51 tabel. Delapan di antaranya milik Laravel (antrean, sesi, cache), sisanya 43 tabel aplikasi yang dibagi per modul di bawah.

Cara membaca garis: ujung bercabang berarti banyak, ujung tunggal berarti satu. Contohnya satu `users` punya banyak `asset_loans`. Tulisan di garis adalah nama kolomnya, tanpa akhiran `_id`. Tabel besar hanya menampilkan kolom penting, sisanya ada di kamus database.

### Akun, role, dan keamanan

![ERD akun, role, dan keamanan](gambar/erd-akun.png)

*Gambar: ERD akun, role, dan keamanan.*

### Persuratan dan disposisi

![ERD persuratan dan disposisi](gambar/erd-persuratan.png)

*Gambar: ERD persuratan dan disposisi.*

### Arsip dan lampiran

Garis dari surat ke arsip dan dari lampiran ke pemiliknya tidak dijaga database. Hubungannya memakai dua kolom, jenis dan nomor (polymorphic), sehingga satu tabel bisa menempel ke banyak tabel.

![ERD arsip dan lampiran](gambar/erd-arsip.png)

*Gambar: ERD arsip dan lampiran.*

### Inventaris

![ERD inventaris](gambar/erd-inventaris.png)

*Gambar: ERD inventaris.*

### BMD

![ERD barang milik daerah](gambar/erd-bmd.png)

*Gambar: ERD barang milik daerah.*

### Kendaraan

![ERD kendaraan](gambar/erd-kendaraan.png)

*Gambar: ERD kendaraan.*

### Keuangan dan perjalanan dinas

![ERD keuangan dan perjalanan dinas](gambar/erd-keuangan.png)

*Gambar: ERD keuangan dan perjalanan dinas.*

### Fasilitas dan protokol

![ERD fasilitas dan protokol](gambar/erd-fasilitas.png)

*Gambar: ERD fasilitas dan protokol.*

### Yang dilakukan database saat data induk dihapus

| Aturan | Artinya | Contoh |
|---|---|---|
| `restrict` | Data induk tidak bisa dihapus selama masih dipakai | Ruangan yang punya booking |
| `cascade` | Data anak ikut terhapus | Rincian barang saat permintaan ATK dihapus |
| `set null` | Data anak tetap ada, penunjuknya dikosongkan | Pemberi role saat akunnya dihapus |

## 8. Kamus database

### Akun, role, dan keamanan

#### Tabel `users`

Akun yang bisa masuk ke aplikasi, sekaligus biodata singkat pemiliknya.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `name` | varchar(255) | tidak | Nama |
| `email` | varchar(255) | tidak | Alamat email |
| `email_verified_at` | timestamp | ya | Waktu email terverifikasi |
| `password` | varchar(255) | tidak | Password teracak, tidak bisa dibaca |
| `remember_token` | varchar(100) | ya | Kunci untuk pilihan Ingat saya |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `employee_number` | varchar(30) | ya | NIP |
| `position` | varchar(150) | ya | Jabatan |
| `must_change_password` | tinyint(1) | tidak | 1 berarti harus ganti password dulu |
| `password_changed_at` | timestamp | ya | Terakhir ganti password |
| `last_login_at` | timestamp | ya | Terakhir masuk |
| `deactivated_at` | timestamp | ya | Waktu dinonaktifkan. Kosong berarti aktif |
| `photo_path` | varchar(255) | ya | Letak foto profil |
| `phone` | varchar(20) | ya | Nomor HP |
| `gender` | varchar(10) | ya | `male` atau `female` |
| `birth_place` | varchar(100) | ya | Tempat lahir |
| `birth_date` | date | ya | Tanggal lahir |
| `address` | varchar(500) | ya | Alamat tempat tinggal |
| `bio` | varchar(500) | ya | Keterangan diri |
| `must_complete_profile` | tinyint(1) | tidak | 1 berarti harus melengkapi profil dulu |

#### Tabel `roles`

Daftar role (hak akses). Kodenya dipakai langsung di kode program.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `code` | varchar(60) | tidak | Kode singkat |
| `name` | varchar(100) | tidak | Nama |
| `description` | text | ya | Keterangan |
| `is_system` | tinyint(1) | tidak | 1 berarti role bawaan |
| `is_active` | tinyint(1) | tidak | 1 berarti masih dipakai, 0 berarti nonaktif |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `user_roles`

Penghubung akun dan role, lengkap dengan masa berlaku, dasar pemberian, dan riwayat pencabutan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `role_id` | bigint unsigned | tidak | Menunjuk ke tabel `roles` |
| `scope_unit_id` | bigint unsigned | ya | Unit tempat role berlaku, belum dipakai |
| `valid_from` | datetime | tidak | Berlaku mulai |
| `valid_until` | datetime | ya | Berlaku sampai. Kosong berarti tanpa batas |
| `granted_by` | bigint unsigned | ya | Pemberi role → `users` |
| `grant_reason` | varchar(255) | ya | Dasar pemberian, misalnya nomor SK |
| `revoked_at` | datetime | ya | Waktu dicabut |
| `revoked_by` | bigint unsigned | ya | Yang mencabut → `users` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `activity_logs`

Jejak semua aktivitas penting. Isinya hanya bertambah dan tidak bisa diubah dari aplikasi.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `actor_user_id` | bigint unsigned | ya | Pelaku. Kosong bila belum login → `users` |
| `action` | varchar(100) | tidak | Kode aktivitas, misalnya `letter.incoming.created` |
| `subject_type` | varchar(120) | ya | Model yang dikenai aktivitas |
| `subject_id` | bigint unsigned | ya | Nomor baris yang dikenai aktivitas |
| `old_values` | json | ya | Isi sebelum diubah |
| `new_values` | json | ya | Isi sesudah diubah |
| `description` | varchar(500) | ya | Keterangan |
| `ip_address` | varchar(45) | ya | Alamat IP pengirim |
| `user_agent` | varchar(500) | ya | Peramban dan perangkat yang dipakai |
| `created_at` | timestamp | tidak | Waktu dibuat |

#### Tabel `approval_logs`

Catatan setiap keputusan pejabat atas pengajuan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `subject_type` | varchar(120) | tidak | Model pengajuan yang diputuskan |
| `subject_id` | bigint unsigned | tidak | Nomor pengajuan yang diputuskan |
| `approver_user_id` | bigint unsigned | tidak | Pejabat yang memutuskan → `users` |
| `decision` | varchar(20) | tidak | `approved`, `rejected`, atau `cancelled` |
| `note` | text | ya | Catatan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `security_threats`

Kejadian keamanan yang dikenali otomatis dan hasil penanganannya.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `type` | varchar(40) | tidak | Jenis kejadian, misalnya `injection` atau `brute_force` |
| `severity` | varchar(10) | tidak | `high`, `medium`, `low` |
| `status` | varchar(20) | tidak | `open`, `incident`, `handled`, `false_alarm` |
| `ip_address` | varchar(45) | ya | Alamat IP pengirim |
| `user_id` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `target` | varchar(300) | ya | Halaman yang dituju |
| `evidence` | varchar(300) | ya | Potongan bukti |
| `user_agent` | varchar(300) | ya | Peramban dan perangkat yang dipakai |
| `hits` | int unsigned | tidak | Berapa kali berulang |
| `first_seen_at` | timestamp | tidak | Pertama terlihat |
| `last_seen_at` | timestamp | ya | Terakhir terlihat |
| `impact` | varchar(1000) | ya | Dampak, wajib untuk insiden |
| `handling_note` | varchar(1000) | ya | Tindakan yang diambil |
| `handled_by` | bigint unsigned | ya | Super Admin yang menangani → `users` |
| `handled_at` | timestamp | ya | Waktu ditangani |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `blocked_ips`

Alamat IP yang ditolak masuk ke aplikasi.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `ip_address` | varchar(45) | tidak | Alamat IP pengirim |
| `reason` | varchar(255) | tidak | Alasan |
| `blocked_by` | bigint unsigned | ya | Super Admin yang memblokir → `users` |
| `expires_at` | timestamp | ya | Akhir blokir. Kosong berarti sampai dibuka |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |


### Persuratan

#### Tabel `incoming_letters`

Surat masuk yang dicatat admin persuratan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `register_year` | smallint unsigned | tidak | Tahun agenda |
| `agenda_sequence` | int unsigned | tidak | Nomor urut agenda pada tahun itu |
| `external_letter_number` | varchar(120) | ya | Nomor surat dari pengirim |
| `letter_date` | date | ya | Tanggal yang tertulis di surat |
| `received_at` | datetime | tidak | Waktu diterima |
| `sender_name` | varchar(180) | tidak | Nama pengirim |
| `sender_organization` | varchar(180) | ya | Instansi pengirim |
| `subject` | varchar(250) | tidak | Perihal surat |
| `summary` | text | ya | Ringkasan isi |
| `confidentiality` | varchar(25) | tidak | `internal` biasa, `confidential` rahasia |
| `urgency` | varchar(20) | tidak | `normal`, `urgent`, `very_urgent` |
| `received_channel` | varchar(30) | tidak | Cara diterima |
| `recipient_unit_id` | bigint unsigned | ya | Unit penerima → `organizational_units` |
| `registered_by_user_id` | bigint unsigned | tidak | Admin pencatat → `users` |
| `directed_to_user_id` | bigint unsigned | ya | Kepala Bagian yang dituju → `users` |
| `forwarded_at` | datetime | ya | Waktu diteruskan ke Kepala Bagian |
| `completed_at` | datetime | ya | Waktu selesai |
| `status` | varchar(30) | tidak | `registered`, `awaiting_direction`, `in_process`, `completed`, `archived` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `outgoing_letters`

Surat keluar dari konsep sampai terkirim.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `register_year` | smallint unsigned | tidak | Tahun agenda |
| `agenda_sequence` | int unsigned | tidak | Nomor urut agenda pada tahun itu |
| `official_letter_number` | varchar(120) | ya | Nomor surat resmi, diisi saat dikirim |
| `letter_date` | date | ya | Tanggal yang tertulis di surat |
| `subject` | varchar(250) | tidak | Perihal surat |
| `recipient_name` | varchar(180) | ya | Tujuan surat |
| `incoming_letter_id` | bigint unsigned | ya | Surat masuk yang dibalas → `incoming_letters` |
| `body_summary` | text | ya | Ringkasan isi |
| `creating_unit_id` | bigint unsigned | ya | Unit pembuat → `organizational_units` |
| `created_by_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `submitted_at` | datetime | ya | Waktu dikirim untuk diperiksa |
| `reviewed_by_user_id` | bigint unsigned | ya | Kepala Bagian yang memutuskan → `users` |
| `reviewed_at` | datetime | ya | Waktu diperiksa atasan |
| `review_note` | text | ya | Catatan dari Kepala Bagian |
| `sent_at` | datetime | ya | Tanggal kirim |
| `status` | varchar(30) | tidak | `draft`, `submitted`, `returned`, `approved`, `sent` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `letter_dispositions`

Satu perintah tindak lanjut dari satu orang ke satu orang. Bisa bertingkat lewat kolom induk.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `parent_disposition_id` | bigint unsigned | ya | Disposisi induk. Kosong berarti disposisi pertama → `letter_dispositions` |
| `incoming_letter_id` | bigint unsigned | tidak | Menunjuk ke tabel `incoming_letters` |
| `from_user_id` | bigint unsigned | tidak | Pemberi disposisi → `users` |
| `to_user_id` | bigint unsigned | ya | Penerima disposisi → `users` |
| `to_unit_id` | bigint unsigned | ya | Unit tujuan, rancangan awal → `organizational_units` |
| `instruction` | text | tidak | Isi perintah |
| `priority` | varchar(20) | tidak | `normal`, `urgent`, `immediate` |
| `due_at` | datetime | ya | Tenggat |
| `status` | varchar(25) | tidak | `assigned`, `accepted`, `in_progress`, `delegated`, `submitted`, `returned`, `approved`, `cancelled` |
| `submitted_at` | datetime | ya | Waktu dikirim untuk diperiksa |
| `reviewed_at` | datetime | ya | Waktu diperiksa atasan |
| `reviewed_by` | bigint unsigned | ya | Atasan yang menyetujui hasil → `users` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `letter_disposition_updates`

Riwayat progres tiap disposisi. Lampiran hasil menempel di sini.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `letter_disposition_id` | bigint unsigned | tidak | Menunjuk ke tabel `letter_dispositions` |
| `updated_by_user_id` | bigint unsigned | tidak | Yang menulis progres → `users` |
| `status` | varchar(25) | tidak | Status disposisi saat dicatat |
| `progress_note` | text | ya | Isi progres |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |


### Arsip dan lampiran

#### Tabel `archive_classifications`

Kode klasifikasi arsip beserta lama simpannya.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `code` | varchar(60) | tidak | Kode singkat |
| `name` | varchar(180) | tidak | Nama |
| `description` | text | ya | Keterangan |
| `retention_active_months` | smallint unsigned | ya | Lama simpan aktif dalam bulan. Kosong berarti tanpa batas |
| `final_disposition` | varchar(30) | ya | Nasib akhir: `permanent` atau `destroyed`. Kosong berarti dipilih nanti |
| `is_active` | tinyint(1) | tidak | 1 berarti masih dipakai, 0 berarti nonaktif |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `archive_records`

Arsip yang sudah didaftarkan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `archive_code` | varchar(80) | tidak | Kode arsip ARS-TAHUN-0001 |
| `archive_classification_id` | bigint unsigned | tidak | Klasifikasi → `archive_classifications` |
| `title` | varchar(200) | tidak | Judul |
| `description` | text | ya | Keterangan |
| `source_type` | varchar(255) | ya | Asal arsip: model surat masuk atau surat keluar |
| `source_id` | bigint unsigned | ya | Nomor surat asalnya |
| `record_date` | date | ya | Tanggal dokumen, awal hitungan masa simpan |
| `retention_until` | date | ya | Akhir masa aktif, dihitung otomatis |
| `archive_status` | varchar(25) | tidak | `active`, `permanent`, atau `destroyed` |
| `physical_location` | varchar(180) | ya | Letak berkas fisik, misalnya rak dan boks |
| `disposal_reference` | varchar(120) | ya | Nomor berita acara pemusnahan |
| `disposed_at` | datetime | ya | Waktu nasib akhir ditetapkan |
| `disposed_by_user_id` | bigint unsigned | ya | Petugas yang menetapkan nasib akhir → `users` |
| `registered_by_user_id` | bigint unsigned | tidak | Petugas yang mendaftarkan → `users` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `documents`

Semua lampiran dari semua modul, dalam satu tabel.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `title` | varchar(200) | tidak | Judul |
| `documentable_type` | varchar(120) | tidak | Model pemilik lampiran |
| `documentable_id` | bigint unsigned | tidak | Nomor baris pemilik lampiran |
| `disk` | varchar(40) | tidak | Tempat simpan, selalu `local` (tidak bisa dibuka lewat URL langsung) |
| `path` | varchar(500) | tidak | Letak berkas di tempat simpan |
| `original_filename` | varchar(255) | tidak | Nama berkas asli |
| `mime_type` | varchar(120) | tidak | Jenis berkas |
| `file_size_bytes` | bigint unsigned | tidak | Ukuran berkas |
| `uploaded_by_user_id` | bigint unsigned | tidak | Pengunggah → `users` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |


### Inventaris

#### Tabel `asset_categories`

Kategori aset kantor.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `code` | varchar(40) | tidak | Kode singkat |
| `name` | varchar(140) | tidak | Nama |
| `is_active` | tinyint(1) | tidak | 1 berarti masih dipakai, 0 berarti nonaktif |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `assets`

Aset kantor yang bisa dipinjam pegawai.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `asset_code` | varchar(60) | tidak | Kode aset |
| `asset_category_id` | bigint unsigned | tidak | Menunjuk ke tabel `asset_categories` |
| `name` | varchar(180) | tidak | Nama |
| `brand` | varchar(100) | ya | Merek |
| `condition` | varchar(25) | tidak | `good` baik, `minor_damage` rusak ringan, `major_damage` rusak berat |
| `status` | varchar(25) | tidak | `available`, `loaned`, `maintenance`, `retired` |
| `qr_code_value` | varchar(100) | ya | Isi kode QR |
| `notes` | text | ya | Catatan |
| `created_by_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `asset_loans`

Peminjaman aset.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `loan_number` | varchar(50) | tidak | Nomor pinjam LOAN-TAHUN-0001 |
| `asset_id` | bigint unsigned | tidak | Menunjuk ke tabel `assets` |
| `requester_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `starts_at` | datetime | tidak | Waktu mulai |
| `expected_return_at` | datetime | tidak | Rencana kembali |
| `purpose` | text | tidak | Keperluan |
| `status` | varchar(25) | tidak | `submitted`, `approved`, `issued`, `returned`, `rejected`, `cancelled` |
| `issued_at` | datetime | ya | Waktu aset diserahkan |
| `returned_at` | datetime | ya | Waktu aset kembali |
| `return_condition` | varchar(25) | ya | Kondisi saat kembali atau setelah dipakai |
| `return_note` | varchar(500) | ya | Catatan kerusakan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `supply_categories`

Kategori barang ATK.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `code` | varchar(40) | tidak | Kode singkat |
| `name` | varchar(140) | tidak | Nama |
| `is_active` | tinyint(1) | tidak | 1 berarti masih dipakai, 0 berarti nonaktif |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `supply_items`

Barang ATK dan jumlah stoknya sekarang.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `sku` | varchar(60) | tidak | Kode barang ATK |
| `supply_category_id` | bigint unsigned | tidak | Menunjuk ke tabel `supply_categories` |
| `name` | varchar(180) | tidak | Nama |
| `unit` | varchar(30) | tidak | Satuan, misalnya rim atau buah |
| `minimum_stock` | decimal(18,3) | tidak | Batas stok rendah |
| `current_stock` | decimal(18,3) | tidak | Stok sekarang. Hanya diubah lewat `StockLedger` |
| `is_active` | tinyint(1) | tidak | 1 berarti masih dipakai, 0 berarti nonaktif |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `stock_requests`

Permintaan ATK (kepala permintaan).

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `request_number` | varchar(50) | tidak | Nomor pengajuan, dibuat otomatis |
| `requester_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `purpose` | text | tidak | Keperluan |
| `needed_at` | datetime | ya | Tanggal dibutuhkan |
| `status` | varchar(25) | tidak | `submitted`, `approved`, `issued`, `rejected`, `cancelled` |
| `approved_by` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `approved_at` | datetime | ya | Waktu disetujui |
| `rejection_reason` | text | ya | Alasan ditolak, dikembalikan, atau dibatalkan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `stock_request_items`

Rincian barang pada satu permintaan ATK.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `stock_request_id` | bigint unsigned | tidak | Menunjuk ke tabel `stock_requests` |
| `supply_item_id` | bigint unsigned | tidak | Menunjuk ke tabel `supply_items` |
| `requested_quantity` | decimal(18,3) | tidak | Jumlah diminta |
| `approved_quantity` | decimal(18,3) | ya | Jumlah disetujui |
| `issued_quantity` | decimal(18,3) | tidak | Jumlah yang dikeluarkan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `stock_transactions`

Kartu stok: setiap barang masuk, keluar, atau penyesuaian.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `supply_item_id` | bigint unsigned | tidak | Menunjuk ke tabel `supply_items` |
| `stock_request_id` | bigint unsigned | ya | Menunjuk ke tabel `stock_requests` |
| `type` | varchar(20) | tidak | `opening`, `in`, `out`, `adjustment` |
| `quantity` | decimal(18,3) | tidak | Jumlah berubah. Negatif berarti keluar |
| `balance_after` | decimal(18,3) | tidak | Sisa stok setelah perubahan |
| `note` | varchar(255) | ya | Catatan |
| `user_id` | bigint unsigned | ya | Pencatat → `users` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |


### BMD

#### Tabel `bmd_assets`

Barang milik daerah, satu baris untuk satu unit barang.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `bmd_code` | varchar(80) | tidak | NIBAR, nomor induk barang |
| `asset_id` | bigint unsigned | ya | Aset inventaris yang sama, bila ada → `assets` |
| `group_code` | varchar(5) | ya | Golongan barang, 1.3.1 sampai 1.5.4 |
| `item_code` | varchar(20) | ya | Kode barang 7 tingkat |
| `name` | varchar(200) | tidak | Nama |
| `details` | json | ya | Spesifikasi sesuai golongan, misalnya luas tanah atau nomor rangka |
| `category` | varchar(100) | ya | Kategori lama, sebelum ada golongan |
| `acquisition_method` | varchar(30) | ya | Cara perolehan, misalnya `purchase` atau `grant` |
| `acquired_on` | date | ya | Tanggal perolehan |
| `acquisition_document` | varchar(150) | ya | Nomor dokumen perolehan |
| `year_acquired` | smallint unsigned | ya | Tahun perolehan |
| `acquisition_value` | decimal(18,2) | ya | Nilai barang dalam rupiah |
| `is_capitalized` | tinyint(1) | ya | 1 intrakomptabel, 0 ekstrakomptabel |
| `organizational_unit_id` | bigint unsigned | ya | Menunjuk ke tabel `organizational_units` |
| `room_id` | bigint unsigned | ya | Menunjuk ke tabel `rooms` |
| `holder_name` | varchar(150) | ya | Pemakai atau penanggung jawab |
| `condition` | varchar(25) | tidak | `good` baik, `minor_damage` rusak ringan, `major_damage` rusak berat |
| `bmd_status` | varchar(25) | tidak | `active`, `missing`, `deleted` |
| `last_inventoried_on` | date | ya | Tanggal inventarisasi terakhir |
| `notes` | text | ya | Catatan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `bmd_transactions`

Riwayat tiap barang (KIBAR). Laporan semester dihitung dari tabel ini.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `bmd_asset_id` | bigint unsigned | tidak | Menunjuk ke tabel `bmd_assets` |
| `type` | varchar(30) | tidak | Jenis kejadian, misalnya `acquisition`, `placement`, `deletion` |
| `group_code` | varchar(5) | ya | Golongan barang, 1.3.1 sampai 1.5.4 |
| `transaction_date` | date | tidak | Tanggal kejadian |
| `document_number` | varchar(150) | ya | Nomor dokumen sumber |
| `description` | varchar(500) | ya | Keterangan |
| `cost` | decimal(18,2) | ya | Biaya dalam rupiah |
| `value_change` | decimal(18,2) | tidak | Perubahan nilai, dipakai menghitung saldo laporan |
| `quantity_change` | tinyint | tidak | Perubahan jumlah unit: 1, 0, atau -1 |
| `user_id` | bigint unsigned | ya | Pencatat → `users` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `organizational_units`

Unit organisasi. Dipakai sebagai unit pemakai BMD.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `parent_id` | bigint unsigned | ya | Unit induk → `organizational_units` |
| `code` | varchar(40) | tidak | Kode singkat |
| `name` | varchar(160) | tidak | Nama |
| `unit_type` | varchar(40) | tidak | Jenis unit |
| `description` | text | ya | Keterangan |
| `is_active` | tinyint(1) | tidak | 1 berarti masih dipakai, 0 berarti nonaktif |
| `effective_from` | date | ya | Berlaku mulai |
| `effective_until` | date | ya | Berlaku sampai |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |


### Kendaraan

#### Tabel `vehicles`

Kendaraan dinas.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `license_plate` | varchar(20) | tidak | Nomor polisi |
| `make` | varchar(80) | ya | Merek |
| `model` | varchar(100) | ya | Tipe |
| `manufacture_year` | smallint unsigned | ya | Tahun pembuatan |
| `passenger_capacity` | smallint unsigned | ya | Kapasitas penumpang |
| `status` | varchar(25) | tidak | `available`, `in_use`, `maintenance`, `retired` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `odometer` | decimal(12,1) | tidak | Km terakhir, tidak pernah mundur |
| `tax_due_on` | date | ya | Jatuh tempo pajak tahunan |
| `stnk_expires_on` | date | ya | STNK berlaku sampai |
| `next_service_on` | date | ya | Servis berikutnya (tanggal) |
| `next_service_km` | decimal(12,1) | ya | Servis berikutnya (km) |
| `notes` | text | ya | Catatan |
| `category` | varchar(20) | tidak | `operational`, `official`, `personal` |
| `item_code` | varchar(30) | ya | Kode barang BMD |
| `engine_cc` | smallint unsigned | ya | Isi silinder |
| `color` | varchar(40) | ya | Warna |
| `chassis_number` | varchar(50) | ya | Nomor rangka |
| `engine_number` | varchar(50) | ya | Nomor mesin |
| `bpkb_number` | varchar(50) | ya | Nomor BPKB |
| `equipment` | varchar(500) | ya | Perlengkapan yang melekat |
| `annual_budget` | decimal(15,2) | ya | Pagu pemeliharaan setahun |
| `km_per_liter` | decimal(5,2) | ya | Standar km per liter |
| `monthly_fuel_liters` | smallint unsigned | ya | Jatah BBM sebulan |

#### Tabel `driver_licenses`

SIM pengemudi. Satu pengemudi satu SIM.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `user_id` | bigint unsigned | tidak | Pengemudi → `users` |
| `license_type` | varchar(10) | tidak | Golongan SIM |
| `license_number` | varchar(50) | tidak | Nomor SIM |
| `expires_on` | date | tidak | Berlaku sampai |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `vehicle_requests`

Permohonan kendaraan dari pegawai.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `request_number` | varchar(50) | tidak | Nomor permohonan VR-TAHUN-0001 |
| `requester_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `vehicle_id` | bigint unsigned | ya | Mobil yang ditugaskan → `vehicles` |
| `purpose` | text | tidak | Keperluan |
| `destination` | varchar(255) | tidak | Tujuan |
| `starts_at` | datetime | tidak | Waktu mulai |
| `ends_at` | datetime | tidak | Waktu selesai |
| `passenger_count` | smallint unsigned | tidak | Jumlah penumpang |
| `status` | varchar(25) | tidak | `submitted`, `approved`, `assigned`, `completed`, `rejected`, `cancelled` |
| `rejection_reason` | text | ya | Alasan ditolak, dikembalikan, atau dibatalkan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `vehicle_assignments`

Penugasan mobil dan pengemudi untuk satu permohonan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `vehicle_request_id` | bigint unsigned | tidak | Permohonan. Satu permohonan satu penugasan → `vehicle_requests` |
| `vehicle_id` | bigint unsigned | tidak | Menunjuk ke tabel `vehicles` |
| `driver_user_id` | bigint unsigned | tidak | Pengemudi → `users` |
| `assigned_by_user_id` | bigint unsigned | tidak | Admin yang menugaskan → `users` |
| `planned_start_at` | datetime | tidak | Rencana berangkat |
| `planned_end_at` | datetime | tidak | Rencana kembali |
| `actual_start_at` | datetime | ya | Berangkat sebenarnya |
| `actual_end_at` | datetime | ya | Kembali sebenarnya |
| `odometer_start` | decimal(12,1) | ya | Km awal |
| `odometer_end` | decimal(12,1) | ya | Km akhir |
| `return_notes` | text | ya | Catatan masalah mobil |
| `status` | varchar(20) | tidak | `assigned`, `confirmed`, `departed`, `returned`, `declined`, `cancelled` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `return_condition` | varchar(20) | ya | `good` atau `needs_repair` |
| `decline_reason` | text | ya | Alasan pengemudi mengembalikan tugas |

#### Tabel `vehicle_usage_logs`

Catatan berangkat dan kembali tiap penugasan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `vehicle_assignment_id` | bigint unsigned | tidak | Menunjuk ke tabel `vehicle_assignments` |
| `recorded_by_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `event_type` | varchar(30) | tidak | `departure` berangkat, `return` kembali |
| `happened_at` | datetime | tidak | Waktu kejadian |
| `odometer` | decimal(12,1) | ya | Angka km |
| `note` | text | ya | Catatan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `vehicle_expenses`

Biaya kendaraan: BBM, servis, perbaikan, pajak, tol.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `vehicle_id` | bigint unsigned | tidak | Menunjuk ke tabel `vehicles` |
| `recorded_by_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `type` | varchar(20) | tidak | `fuel`, `service`, `repair`, `tax`, `toll`, `other` |
| `spent_on` | date | tidak | Tanggal pada bukti |
| `odometer` | decimal(12,1) | ya | Angka km |
| `cost` | decimal(15,2) | tidak | Biaya dalam rupiah |
| `receipt_number` | varchar(100) | ya | Nomor struk atau nota |
| `description` | varchar(300) | tidak | Keterangan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `vehicle_assignment_id` | bigint unsigned | ya | Perjalanan terkait → `vehicle_assignments` |
| `vendor` | varchar(150) | ya | SPBU, bengkel, atau penyedia |
| `materials` | varchar(300) | ya | Barang atau bahan yang dipakai |
| `fuel_type` | varchar(30) | ya | Jenis BBM |
| `liters` | decimal(8,2) | ya | Jumlah liter atau kWh |
| `no_receipt_reason` | varchar(300) | ya | Pernyataan bila struk tidak ada |
| `status` | varchar(20) | tidak | `submitted`, `verified`, `approved`, `paid`, `rejected` |
| `verified_by_user_id` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `verified_at` | timestamp | ya | Waktu diperiksa |
| `rejection_reason` | varchar(300) | ya | Alasan ditolak, dikembalikan, atau dibatalkan |
| `approved_by` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `approved_at` | timestamp | ya | Waktu disetujui |
| `paid_on` | date | ya | Tanggal dibayar |
| `payment_reference` | varchar(100) | ya | Nomor bukti pembayaran |
| `paid_by_user_id` | bigint unsigned | ya | Menunjuk ke tabel `users` |


### Keuangan dan perjalanan dinas

#### Tabel `cash_requests`

Pengajuan uang: panjar atau penggantian uang pribadi.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `request_number` | varchar(30) | tidak | Nomor pengajuan, dibuat otomatis |
| `requester_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `kind` | varchar(20) | tidak | `advance` uang panjar, `reimburse` ganti uang pribadi |
| `purpose` | varchar(300) | tidak | Keperluan |
| `basis` | varchar(200) | tidak | Dasar kegiatan atau pengajuan, misalnya nomor undangan |
| `amount` | decimal(15,2) | tidak | Jumlah yang diajukan |
| `needed_on` | date | ya | Tanggal uang dibutuhkan |
| `status` | varchar(20) | tidak | `submitted`, `approved`, `paid`, `reported`, `settled`, `rejected`, `cancelled` |
| `approved_by` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `approved_at` | timestamp | ya | Waktu disetujui |
| `rejection_reason` | varchar(500) | ya | Alasan ditolak, dikembalikan, atau dibatalkan |
| `paid_on` | date | ya | Tanggal dibayar |
| `payment_reference` | varchar(100) | ya | Nomor bukti pembayaran |
| `paid_by_user_id` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `used_amount` | decimal(15,2) | ya | Jumlah yang benar-benar terpakai |
| `report_notes` | varchar(300) | ya | Isi laporan atau keterangan pertanggungjawaban |
| `reported_at` | timestamp | ya | Waktu laporan dikirim |
| `settled_on` | date | ya | Tanggal selesai |
| `settlement_reference` | varchar(100) | ya | Nomor bukti setor sisa atau kurang bayar |
| `settled_by_user_id` | bigint unsigned | ya | Bendahara yang menerima LPJ → `users` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `official_travel_request_id` | bigint unsigned | ya | Perjalanan dinas asalnya. Kosong bila pengajuan biasa → `official_travel_requests` |

#### Tabel `official_travel_requests`

Perjalanan dinas.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `request_number` | varchar(50) | tidak | Nomor pengajuan PD-TAHUN-0001 |
| `requester_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `purpose` | text | tidak | Keperluan |
| `destination` | varchar(255) | tidak | Tempat tujuan |
| `departure_at` | datetime | tidak | Waktu berangkat |
| `return_at` | datetime | tidak | Waktu kembali menurut surat tugas |
| `transport_mode` | varchar(30) | ya | `dinas`, `darat`, `kereta`, `udara`, `laut` |
| `status` | varchar(25) | tidak | `submitted`, `verified`, `approved`, `reported`, `completed`, `rejected`, `cancelled` |
| `approved_by` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `approved_at` | datetime | ya | Waktu disetujui |
| `rejection_reason` | text | ya | Alasan ditolak, dikembalikan, atau dibatalkan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `basis` | varchar(200) | ya | Dasar kegiatan atau pengajuan, misalnya nomor undangan |
| `purpose_type` | varchar(20) | tidak | `duty` dinas, `training` pelatihan |
| `scope` | varchar(20) | tidak | `outside` luar kabupaten, `local` dalam kabupaten |
| `province` | varchar(60) | ya | Provinsi tujuan, penentu tarif |
| `verified_by_user_id` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `verified_at` | timestamp | ya | Waktu diperiksa |
| `assignment_number` | varchar(60) | ya | Nomor surat tugas |
| `actual_return_at` | datetime | ya | Waktu kembali sebenarnya |
| `report_notes` | text | ya | Isi laporan atau keterangan pertanggungjawaban |
| `reported_at` | timestamp | ya | Waktu laporan dikirim |

#### Tabel `official_travel_participants`

Peserta tiap perjalanan dinas beserta rincian biayanya.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `official_travel_request_id` | bigint unsigned | tidak | Menunjuk ke tabel `official_travel_requests` |
| `participant_name` | varchar(180) | tidak | Nama peserta |
| `participant_role` | varchar(30) | tidak | `leader` ketua rombongan atau `participant` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `user_id` | bigint unsigned | ya | Akun peserta. Kosong untuk peserta luar → `users` |
| `position` | varchar(150) | ya | Jabatan |
| `employee_number` | varchar(30) | ya | NIP |
| `tier` | varchar(20) | ya | Tingkat biaya sesuai jabatan |
| `lodging_mode` | varchar(20) | ya | `hotel`, `shared`, `allowance`, `none` |
| `daily_amount` | decimal(15,2) | tidak | Rencana uang harian |
| `daily_used` | decimal(15,2) | ya | Uang harian terpakai |
| `transport_amount` | decimal(15,2) | tidak | Rencana transport |
| `transport_used` | decimal(15,2) | ya | Transport terpakai |
| `lodging_amount` | decimal(15,2) | tidak | Rencana penginapan |
| `lodging_used` | decimal(15,2) | ya | Penginapan terpakai |
| `representation_amount` | decimal(15,2) | tidak | Rencana uang representasi |
| `representation_used` | decimal(15,2) | ya | Uang representasi terpakai |


### Fasilitas dan protokol

#### Tabel `rooms`

Ruangan yang bisa dibooking.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `room_code` | varchar(50) | tidak | Kode ruangan |
| `name` | varchar(160) | tidak | Nama |
| `capacity` | smallint unsigned | tidak | Kapasitas orang |
| `room_type` | varchar(30) | tidak | `meeting`, `auditorium`, `reception`, `other` |
| `status` | varchar(20) | tidak | `active`, `maintenance`, `retired` |
| `usage_notes` | text | ya | Catatan pemakaian |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `location` | varchar(150) | ya | Tempat |
| `facilities` | varchar(300) | ya | Fasilitas |

#### Tabel `room_bookings`

Booking ruangan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `booking_number` | varchar(50) | tidak | Nomor booking RB-TAHUN-0001 |
| `room_id` | bigint unsigned | tidak | Menunjuk ke tabel `rooms` |
| `requester_user_id` | bigint unsigned | tidak | Menunjuk ke tabel `users` |
| `purpose` | varchar(250) | tidak | Keperluan |
| `attendee_count` | smallint unsigned | tidak | Jumlah peserta |
| `starts_at` | datetime | tidak | Waktu mulai |
| `ends_at` | datetime | tidak | Waktu selesai |
| `status` | varchar(25) | tidak | `submitted`, `approved`, `ready`, `completed`, `rejected`, `cancelled` |
| `rejection_reason` | text | ya | Alasan ditolak, dikembalikan, atau dibatalkan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `needs` | varchar(300) | ya | Kebutuhan ruangan, misalnya proyektor |
| `approved_by` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `approved_at` | timestamp | ya | Waktu disetujui |
| `prepared_by_user_id` | bigint unsigned | ya | Admin yang menyiapkan ruangan → `users` |
| `prepared_at` | timestamp | ya | Waktu ruangan siap |
| `completed_by_user_id` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `completed_at` | timestamp | ya | Waktu selesai |
| `return_condition` | varchar(20) | ya | `good` atau `needs_repair` |
| `completion_notes` | varchar(300) | ya | Catatan pemeriksaan setelah dipakai |
| `move_note` | varchar(300) | ya | Catatan pindah ruangan |

#### Tabel `events`

Kegiatan protokol.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `event_number` | varchar(50) | tidak | Nomor kegiatan EVT-TAHUN-0001 |
| `title` | varchar(220) | tidak | Judul |
| `event_type` | varchar(40) | tidak | `upacara`, `rapat`, `kunjungan`, `lainnya` |
| `coordinator_user_id` | bigint unsigned | tidak | Admin protokol pembuat kegiatan → `users` |
| `starts_at` | datetime | tidak | Waktu mulai |
| `ends_at` | datetime | tidak | Waktu selesai |
| `location` | varchar(255) | ya | Tempat |
| `description` | text | ya | Keterangan |
| `status` | varchar(25) | tidak | `submitted`, `approved`, `completed`, `rejected`, `cancelled` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `basis` | varchar(200) | ya | Dasar kegiatan atau pengajuan, misalnya nomor undangan |
| `leader` | varchar(150) | ya | Pejabat yang memimpin atau hadir |
| `dress_code` | varchar(150) | ya | Pakaian |
| `attendee_count` | smallint unsigned | ya | Jumlah peserta |
| `needs` | varchar(300) | ya | Kebutuhan ruangan, misalnya proyektor |
| `room_id` | bigint unsigned | ya | Ruangan yang diminta → `rooms` |
| `room_booking_id` | bigint unsigned | ya | Booking yang dibuat otomatis saat disetujui → `room_bookings` |
| `approved_by` | bigint unsigned | ya | Menunjuk ke tabel `users` |
| `approved_at` | timestamp | ya | Waktu disetujui |
| `rejection_reason` | varchar(500) | ya | Alasan ditolak, dikembalikan, atau dibatalkan |
| `actual_attendees` | smallint unsigned | ya | Jumlah yang hadir |
| `report_notes` | text | ya | Isi laporan atau keterangan pertanggungjawaban |
| `completed_at` | timestamp | ya | Waktu selesai |

#### Tabel `event_agendas`

Susunan acara tiap kegiatan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `event_id` | bigint unsigned | tidak | Menunjuk ke tabel `events` |
| `sequence_number` | smallint unsigned | tidak | Nomor urut acara |
| `agenda_title` | varchar(180) | tidak | Mata acara |
| `starts_at` | datetime | tidak | Waktu mulai |
| `ends_at` | datetime | tidak | Waktu selesai |
| `person_in_charge` | varchar(180) | ya | Pengisi acara |
| `notes` | text | ya | Catatan |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `event_guests`

Tamu kegiatan dan urutan tempat duduknya.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `event_id` | bigint unsigned | tidak | Menunjuk ke tabel `events` |
| `name` | varchar(150) | tidak | Nama |
| `position` | varchar(150) | tidak | Jabatan |
| `seating_rank` | tinyint unsigned | tidak | Urutan tempat duduk, 0 paling depan |
| `attendance` | varchar(20) | tidak | `invited`, `confirmed`, `absent` |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `event_tasks`

Tugas petugas pada kegiatan.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `event_id` | bigint unsigned | tidak | Menunjuk ke tabel `events` |
| `task_title` | varchar(180) | tidak | Nama tugas |
| `description` | text | ya | Keterangan |
| `assigned_to_user_id` | bigint unsigned | ya | Petugas → `users` |
| `due_at` | datetime | ya | Tenggat |
| `priority` | varchar(20) | tidak | `low`, `normal`, `high`, `urgent` |
| `status` | varchar(25) | tidak | `completed` bila sudah selesai |
| `completed_at` | datetime | ya | Waktu selesai |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |
| `result_notes` | varchar(300) | ya | Catatan hasil |
| `completed_by_user_id` | bigint unsigned | ya | Menunjuk ke tabel `users` |


### Kepegawaian (rancangan awal)

#### Tabel `employees`

Data pegawai rancangan awal. Saat ini hanya diisi seeder, tidak punya halaman.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `employee_number` | varchar(50) | tidak | NIP |
| `full_name` | varchar(180) | tidak | Nama lengkap |
| `email` | varchar(190) | ya | Alamat email |
| `phone` | varchar(25) | ya | Nomor HP |
| `employment_status` | varchar(30) | tidak | Status kepegawaian |
| `joined_at` | date | ya | Tanggal masuk |
| `left_at` | date | ya | Tanggal keluar |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `positions`

Jabatan rancangan awal. Saat ini hanya diisi seeder, tidak punya halaman.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `code` | varchar(40) | tidak | Kode singkat |
| `name` | varchar(160) | tidak | Nama |
| `position_type` | varchar(40) | tidak | Jenis jabatan |
| `description` | text | ya | Keterangan |
| `is_active` | tinyint(1) | tidak | 1 berarti masih dipakai, 0 berarti nonaktif |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |

#### Tabel `employee_assignments`

Penempatan pegawai di unit, rancangan awal. Saat ini hanya diisi seeder, tidak punya halaman.

| Kolom | Tipe | Boleh kosong | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | tidak | Nomor unik baris |
| `employee_id` | bigint unsigned | tidak | Menunjuk ke tabel `employees` |
| `organizational_unit_id` | bigint unsigned | tidak | Menunjuk ke tabel `organizational_units` |
| `position_id` | bigint unsigned | ya | Menunjuk ke tabel `positions` |
| `assignment_type` | varchar(30) | tidak | Jenis penempatan |
| `starts_on` | date | tidak | Mulai bertugas |
| `ends_on` | date | ya | Selesai bertugas |
| `is_primary` | tinyint(1) | tidak | 1 berarti jabatan utama |
| `reference_number` | varchar(100) | ya | Nomor SK |
| `created_at` | timestamp | ya | Waktu dibuat |
| `updated_at` | timestamp | ya | Waktu terakhir diubah |


### Tabel bawaan Laravel

| Tabel | Gunanya |
|---|---|
| `migrations` | Daftar perubahan struktur database yang sudah dijalankan |
| `sessions` | Sesi pengguna yang sedang masuk |
| `password_reset_tokens` | Tautan reset password yang masih berlaku |
| `cache`, `cache_locks` | Simpanan sementara, termasuk hitungan gagal login |
| `jobs`, `job_batches`, `failed_jobs` | Antrean pekerjaan latar belakang |

## 9. Bagian yang belum dipakai

Ditulis di sini supaya tidak dikira fitur yang rusak.

- Sekitar 40 controller masih kerangka kosong dan tidak punya route. Contohnya peminjaman arsip, rekonsiliasi BMD, jadwal perawatan, dan pengaturan sistem.
- Tabel `employees`, `positions`, dan `employee_assignments` hanya diisi seeder. Data pegawai yang dipakai aplikasi ada di `users`.
- Kolom `to_unit_id`, `scope_unit_id`, `recipient_unit_id`, dan `creating_unit_id` disiapkan untuk disposisi dan akses per unit, tetapi belum diatur dari halaman mana pun.
- Halaman rekap `/reports` tidak ada di sidebar. Jalan masuknya akses cepat di dashboard Super Admin, Kepala Bagian, dan Kasubbag.
