# Guide Book SIM-BangUM

Panduan memakai aplikasi, dari masuk pertama kali sampai pekerjaan selesai. Nama menu dan tombol ditulis **tebal**, persis seperti di layar.

**Isi**

1. [Mulai memakai](#1-mulai-memakai)
2. [Mengenal tampilan](#2-mengenal-tampilan)
3. [Role dan tugasnya](#3-role-dan-tugasnya)
4. [Alur yang berlaku di semua pengajuan](#4-alur-yang-berlaku-di-semua-pengajuan)
5. [Pegawai: mengajukan kebutuhan](#5-pegawai-mengajukan-kebutuhan)
6. [Mengerjakan disposisi dan tugas kegiatan](#6-mengerjakan-disposisi-dan-tugas-kegiatan)
7. [Kepala Bagian dan Kasubbag](#7-kepala-bagian-dan-kasubbag)
8. [Admin Persuratan](#8-admin-persuratan)
9. [Petugas Arsip](#9-petugas-arsip)
10. [Admin Inventaris](#10-admin-inventaris)
11. [Pengurus BMD](#11-pengurus-bmd)
12. [Admin Kendaraan](#12-admin-kendaraan)
13. [Pengemudi](#13-pengemudi)
14. [Bendahara](#14-bendahara)
15. [Admin Fasilitas](#15-admin-fasilitas)
16. [Admin Protokol](#16-admin-protokol)
17. [Admin Perjalanan Dinas](#17-admin-perjalanan-dinas)
18. [Auditor](#18-auditor)
19. [Super Admin](#19-super-admin)
20. [Kalau ada masalah](#20-kalau-ada-masalah)

---

## 1. Mulai memakai

Akun tidak bisa dibuat sendiri. Super Admin yang membuatkan, lalu memberi Anda email dan password sementara.

![Langkah masuk pertama kali](gambar/guide-masuk-pertama.png)

*Gambar: Langkah masuk pertama kali.*

1. Buka alamat aplikasi, isi email dan password, lalu klik **Masuk**.
2. Halaman ganti password terbuka otomatis. Isi **Password saat ini** dengan password sementara, buat yang baru, lalu klik **Simpan Password**.
3. Halaman profil terbuka. Isi foto, nomor HP, jenis kelamin, tempat dan tanggal lahir, serta alamat. Klik **Simpan dan Mulai**.

Password baru minimal 10 karakter, berisi huruf besar, huruf kecil, dan angka. Password berlaku 180 hari, setelah itu aplikasi meminta Anda menggantinya.

Salah password 5 kali membuat akun terkunci 5 menit. Kalau lupa, klik tautan lupa password di halaman masuk, atau minta Super Admin mereset.

## 2. Mengenal tampilan

| Bagian | Letak | Gunanya |
|---|---|---|
| Sidebar | Kiri | Semua menu, dikelompokkan. Klik nama kelompok untuk membuka isinya. Di HP, sidebar dibuka lewat tombol menu |
| Angka di menu | Sebelah nama menu | Jumlah pekerjaan yang menunggu Anda |
| Pencarian | Bar atas | Mencari surat, barang, pengajuan, dan data lain yang boleh Anda buka |
| Bahasa dan tema | Bar atas | Ganti bahasa tampilan, atau mode terang dan gelap |
| Menu akun | Kanan atas | **Profil Saya**, **Ganti Password**, **Keluar** |
| Dashboard | Tengah | Ringkasan, jadwal, dan pekerjaan yang menunggu, sesuai role Anda |

Semua halaman tabel bekerja dengan cara yang sama:

- Kartu di atas menunjukkan jumlah per keadaan.
- Tombol **Filter** menyaring isinya, misalnya hanya yang menunggu persetujuan. Angka di sebelah pilihannya adalah jumlah datanya.
- Tombol **Unduh** dan **Cetak** mengambil semua halaman data sesuai filter yang aktif.
- Kolom cari membaca seluruh data, bukan hanya yang tampil di halaman itu.
- Data terbaru selalu di atas.

Yang tampil di sidebar hanya menu yang boleh Anda buka. Jadi wajar bila tampilan rekan Anda berbeda.

## 3. Role dan tugasnya

Satu orang bisa punya lebih dari satu role. Menunya digabung.

| Role | Tugas di aplikasi | Menu utamanya |
|---|---|---|
| Super Admin | Mengelola akun, hak akses, dan keamanan | Administrasi, dan semua modul |
| Kepala Bagian | Memutuskan pengajuan, uang, perjalanan dinas, surat. Memberi disposisi | Tugas & Persetujuan |
| Kasubbag | Memutuskan pengajuan selain uang dan perjalanan dinas. Meneruskan disposisi | Tugas & Persetujuan |
| Pegawai | Mengajukan kebutuhan, mengerjakan disposisi | Pengajuan Saya |
| Admin Persuratan | Mencatat surat masuk dan keluar | Persuratan |
| Petugas Arsip | Mendaftarkan dan menata arsip | Arsip |
| Admin Inventaris | Mengelola aset dan ATK | Inventaris |
| Pengurus BMD | Mencatat barang milik daerah | BMD |
| Admin Kendaraan | Menugaskan mobil dan pengemudi, memeriksa biaya | Kendaraan |
| Pengemudi | Menjalankan perjalanan, mengirim struk | Tugas & Persetujuan |
| Bendahara | Membayar dan memeriksa LPJ | Keuangan |
| Admin Fasilitas | Menyiapkan dan memeriksa ruangan | Fasilitas |
| Admin Protokol | Merencanakan kegiatan | Protokol |
| Admin Perjalanan Dinas | Menghitung biaya perjalanan | Perjalanan Dinas |
| Auditor | Membaca semua laporan, tidak bisa mengubah data | Laporan |

## 4. Alur yang berlaku di semua pengajuan

Hampir semua pengajuan melewati tiga orang yang berbeda: pemohon, pejabat, lalu admin yang melaksanakan.

![Alur umum pengajuan](gambar/guide-alur-umum.png)

*Gambar: Alur umum pengajuan.*

| Pengajuan | Diputuskan oleh | Dilaksanakan oleh |
|---|---|---|
| Pinjam aset | Kepala Bagian atau Kasubbag | Admin Inventaris |
| Minta ATK | Kepala Bagian atau Kasubbag | Admin Inventaris |
| Booking ruangan | Kepala Bagian atau Kasubbag | Admin Fasilitas |
| Kendaraan | Kepala Bagian atau Kasubbag | Admin Kendaraan, lalu Pengemudi |
| Kegiatan protokol | Kepala Bagian atau Kasubbag | Admin Protokol |
| Biaya kendaraan | Kepala Bagian atau Kasubbag, setelah diperiksa Admin Kendaraan | Bendahara |
| Pengajuan uang | Kepala Bagian saja | Bendahara |
| Perjalanan dinas | Kepala Bagian saja, setelah diperiksa Admin Perjalanan Dinas | Pemohon, lalu Bendahara |

Dua aturan yang selalu berlaku:

- Tidak ada yang bisa menyetujui pengajuannya sendiri.
- Penolakan dan pembatalan selalu disertai alasan, dan pemohon bisa membacanya.

Lampiran maksimal 5 berkas, masing-masing 10 MB, berupa PDF, gambar, Word, Excel, atau PowerPoint.

---

## 5. Pegawai: mengajukan kebutuhan

Semua ada di kelompok menu **Pengajuan Saya**. Sebagian role hanya melihat beberapa di antaranya.

### Pinjam aset

1. Buka **Pinjam Aset**, klik **Ajukan Pinjaman**.
2. Pilih aset, isi keperluan, waktu mulai, dan rencana pengembalian.
3. Klik **Ajukan Peminjaman**.
4. Setelah disetujui, statusnya menjadi **Siap Diserahkan**. Ambil asetnya di Admin Inventaris.
5. Kembalikan sebelum tanggal rencana. Lewat dari itu, statusnya menjadi **Terlambat**.

### Minta ATK

1. Buka **Minta ATK**, klik **Ajukan Permintaan**.
2. Isi keperluan dan tanggal dibutuhkan. Pilih barang dan jumlahnya. Klik **Tambah Barang** untuk barang lain.
3. Klik **Kirim Permintaan**.
4. Saat statusnya **Siap Dikeluarkan**, ambil barangnya di Admin Inventaris.

### Booking ruangan

1. Buka **Booking Ruangan**, klik **Ajukan Booking**.
2. Isi waktu dan jumlah peserta lebih dulu, lalu pilih ruangan. Tulis kebutuhan ruangan bila ada, misalnya proyektor.
3. Klik **Ajukan**.
4. Status **Siap Dipakai** berarti ruangan sudah ditata.

Batal? Klik **Batalkan** selama jadwalnya belum mulai.

### Kendaraan

1. Buka **Kendaraan** di kelompok Pengajuan Saya, klik **Ajukan Permohonan**.
2. Isi tujuan, keperluan, waktu berangkat dan selesai, serta jumlah penumpang.
3. Klik **Kirim Pengajuan**.
4. Saat statusnya **Ditugaskan**, nama pengemudi dan nomor polisi mobil sudah terlihat.

### Pengajuan uang

Ada dua jenis. **Uang panjar** diberikan di awal lalu dipertanggungjawabkan. **Ganti uang pribadi** untuk uang Anda yang sudah terpakai.

![Dua jalur pengajuan uang](gambar/guide-uang.png)

*Gambar: Dua jalur pengajuan uang.*

1. Buka **Pengajuan Uang**, klik **Ajukan Uang**.
2. Isi jenis, keperluan, dasar pengajuan, dan jumlah. Lampiran wajib: surat tugas, undangan, atau nota.
3. Klik **Kirim Pengajuan**.
4. Khusus panjar: setelah uangnya dipakai, klik **Kirim LPJ**, isi jumlah terpakai, dan lampirkan nota.

### Perjalanan dinas

![Alur perjalanan dinas](gambar/guide-perjalanan.png)

*Gambar: Alur perjalanan dinas.*

1. Buka **Perjalanan Dinas**, klik **Ajukan Perjalanan**.
2. Isi keperluan, dasar, wilayah, tujuan, waktu, angkutan, dan pegawai yang ikut.
3. Klik **Ajukan**. Ajukan sebelum berangkat, karena surat tugas tidak bisa terbit mundur.
4. Kalau statusnya **Perlu Diperbaiki**, buka pengajuannya, baca alasannya, klik **Perbaiki**, lalu **Ajukan Ulang**.
5. Setelah disetujui, klik **Cetak Surat Tugas**.
6. Sepulangnya, klik **Kirim LPJ**. Isi waktu kembali, biaya transport dan hotel, laporan hasil, dan lampirkan bukti. Batasnya 5 hari kerja setelah perjalanan.

Batal berangkat? Klik **Batalkan**. Kalau ada biaya yang tidak bisa kembali, isi jumlahnya dan lampirkan bukti.

## 6. Mengerjakan disposisi dan tugas kegiatan

**Disposisi** adalah perintah dari atasan atas sebuah surat.

1. Buka **Disposisi Saya**, klik **Buka** pada disposisinya. Surat dan lampirannya ada di halaman itu.
2. Pilih status diterima atau dikerjakan, tulis catatan, lalu klik **Simpan Progres**. Langkah ini wajib sebelum mengirim hasil.
3. Setelah selesai, isi **Laporan Hasil**, lampirkan berkas bila ada, lalu klik **Kirim Hasil**.
4. Kalau atasan mengembalikan, statusnya **Dikembalikan**. Perbaiki sesuai alasannya, lalu kirim lagi.

Yang sudah dikirim atau selesai pindah ke menu **Riwayat Disposisi**.

**Tugas kegiatan** datang dari Admin Protokol dan menunya muncul hanya bila Anda punya tugas. Buka **Tugas Kegiatan**, isi catatan bila perlu, lalu klik **Tandai Selesai**.

## 7. Kepala Bagian dan Kasubbag

### Memutuskan pengajuan

1. Buka **Inbox Persetujuan**. Semua jenis pengajuan ada di satu tempat, dipisah menjadi tab menurut jenisnya.
2. Baca rincian dan lampirannya.
3. Klik **Setujui**, atau **Tolak** lalu tulis alasannya.

Aplikasi menolak persetujuan yang tidak mungkin dilaksanakan, misalnya stok kurang atau ruangan bentrok. Alasannya langsung ditampilkan.

Kasubbag tidak melihat pengajuan uang dan perjalanan dinas, karena keduanya hanya diputuskan Kepala Bagian.

### Mendisposisikan surat

![Alur surat masuk dan disposisi](gambar/guide-disposisi.png)

*Gambar: Alur surat masuk dan disposisi.*

1. Kepala Bagian membuka **Surat Menunggu Disposisi**, klik **Disposisikan**.
2. Pilih satu atau beberapa penerima, tulis instruksi, pilih prioritas dan tenggat, lalu klik **Kirim Disposisi**.
3. Kasubbag yang menerima disposisi bisa mengerjakannya sendiri, atau membukanya di **Disposisi Saya** dan klik **Teruskan Disposisi**.

### Mereview hasil

1. Buka **Review Hasil**, klik **Review**.
2. Klik **Setujui & Tutup Tugas**, atau isi alasan lalu klik **Kembalikan untuk Diperbaiki**.

### Menyetujui surat keluar (Kepala Bagian)

Buka **Persetujuan Surat Keluar**, klik **Periksa**. Klik **Setujui**, atau isi catatan lalu klik **Kembalikan untuk Diperbaiki**.

## 8. Admin Persuratan

### Surat masuk

1. Buka **Surat Masuk**, klik **Tambah Surat**. Isi data dan lampirkan hasil pindai, lalu klik **Simpan Surat**. Nomor agenda dibuat otomatis.
2. Di halaman detail, pilih Kepala Bagian lalu klik **Teruskan Surat**.
3. Pantau posisinya lewat **Pantau Disposisi**.
4. Setelah statusnya **Selesai**, klik **Serahkan ke Arsip**.

Lampiran hanya bisa dihapus sebelum surat diteruskan.

### Surat keluar

![Alur surat keluar](gambar/guide-surat-keluar.png)

*Gambar: Alur surat keluar.*

1. Buka **Surat Keluar**, klik **Tambah Surat**. Untuk membalas surat masuk, buka surat masuknya dan klik **Buat Balasan**.
2. Klik **Ajukan ke Kepala Bagian**.
3. Setelah disetujui, isi nomor surat, tanggal surat, dan tanggal kirim, lalu klik **Simpan dan Tandai Terkirim**.

## 9. Petugas Arsip

1. Buka **Surat Siap Diarsipkan**. Isinya surat masuk yang sudah diserahkan dan surat keluar yang sudah terkirim.
2. Klik **Daftarkan**. Judul dan tanggal sudah terisi. Pilih klasifikasi, isi lokasi fisik, lalu klik **Simpan**.
3. Dokumen yang bukan surat didaftarkan lewat **Daftar Arsip**, tombol **Daftarkan Arsip**.

Masa simpan dihitung dari klasifikasi. Setelah habis, arsip masuk ke filter **Habis Masa Aktif**. Buka arsipnya, lalu klik **Simpan Permanen** atau **Catat sebagai Dimusnahkan**. Pemusnahan memerlukan nomor berita acara.

Kode klasifikasi dan lama simpannya diatur di menu **Klasifikasi**.

## 10. Admin Inventaris

| Pekerjaan | Menu | Langkah |
|---|---|---|
| Menyerahkan aset | Peminjaman | Klik **Serahkan** pada pinjaman yang sudah disetujui |
| Mencatat aset kembali | Peminjaman | Klik **Catat Kembali**, pilih kondisi, lalu **Catat Pengembalian** |
| Mengeluarkan ATK | Permintaan ATK | Klik **Keluarkan Stok**. Stok berkurang otomatis |
| Menambah stok | Item ATK | Klik **Kartu Stok**, pilih jenis barang masuk, isi jumlah, klik **Simpan Stok** |
| Menyesuaikan stok | Item ATK | Di halaman yang sama, pilih penyesuaian dan isi jumlah hasil hitung |
| Menambah aset | Aset | Klik **Tambah Aset** |
| Mengatur kategori | Kategori | Pilih **Kategori Aset** atau **Kategori ATK**, klik **Tambah Kategori** |

Aset yang kembali rusak berat otomatis berstatus **Perbaikan** dan tidak bisa dipinjam.

## 11. Pengurus BMD

1. Buka **Data BMD**, klik **Catat BMD**. Pilih golongan, isi kode barang, spesifikasi, perolehan, dan nilai.
2. Barang sejenis bisa dicatat sekaligus lewat **Jumlah unit**. Tiap unit tetap mendapat nomor induk (NIBAR) sendiri.
3. Kejadian berikutnya dicatat dari halaman barang lewat **Simpan Transaksi**: penempatan, perubahan kondisi, pemeliharaan, inventarisasi, sampai penghapusan. Semuanya memerlukan tanggal dan nomor dokumen.
4. Salah data? Klik **Koreksi Data**. Koreksi juga tercatat sebagai riwayat.

Cetakan: **Cetak KIBAR** di halaman barang, **Kartu Ruangan (KIR)** untuk isi satu ruangan, dan **Laporan BMD** per semester yang bisa diunduh sebagai CSV.

## 12. Admin Kendaraan

![Alur kendaraan dinas](gambar/guide-kendaraan.png)

*Gambar: Alur kendaraan dinas.*

- **Menugaskan.** Buka **Permohonan**, klik **Tugaskan**, pilih mobil dan pengemudi. Yang tidak bisa dipakai diberi alasan, misalnya STNK habis atau bentrok jadwal.
- **Memeriksa struk.** Buka **BBM & Biaya**. Klik **Verifikasi** atau **Tolak**. Setelah itu pejabat memutuskan, lalu Bendahara membayar.
- **Mencatat servis atau pajak.** Buka **Kendaraan**, pilih mobilnya, isi formulir biaya, klik **Simpan Catatan**. Centang pilihan perawatan selesai bila mobil sudah bisa dipakai.
- **Data SIM.** Menu **Pengemudi**, tombol **Isi SIM** atau **Ubah SIM**.
- **Laporan.** Menu **Laporan Kendaraan**, per semester.

Di menu **Kendaraan**, filter **Perlu Perhatian** berisi kendaraan yang pajak, STNK, atau servisnya sudah dekat.

## 13. Pengemudi

1. Buka **Tugas Saya**, klik **Buka**.
2. Klik **Saya Terima Tugas Ini**. Kalau berhalangan, isi alasan dan klik **Kembalikan ke Admin**.
3. Pada hari keberangkatan, isi **Km Awal** dan klik **Mulai Berangkat**.
4. Setelah kembali, isi **Km Akhir** dan **Kondisi Mobil**, lalu klik **Selesai**. Kalau mobil bermasalah, jelaskan di catatan. Mobilnya otomatis masuk perawatan.
5. Struk BBM, tol, parkir, atau perbaikan dikirim lewat **BBM & Biaya**, tombol **Kirim Bukti**.

## 14. Bendahara

**Pembayaran Uang** untuk panjar, penggantian uang, dan perjalanan dinas:

- Filter **Perlu Dibayar**: isi tanggal bayar dan nomor bukti, klik **Sudah Dibayar**.
- Filter **LPJ Perlu Diperiksa**: cek nota, lalu klik **Terima LPJ** atau **Kembalikan** dengan alasan. Kalau jumlahnya berbeda dari panjar, isi nomor bukti selisihnya.

**Pembayaran Kendaraan** untuk BBM dan servis yang sudah disetujui. Caranya sama.

Pembayaran atas pengajuan Anda sendiri harus diproses bendahara lain atau Super Admin.

## 15. Admin Fasilitas

1. Buka **Booking**. Booking yang disetujui ada di filter **Perlu Disiapkan**.
2. Tata ruangannya sesuai kebutuhan, lalu klik **Tandai Siap**.
3. Setelah acara, pilih filter **Perlu Diperiksa**, klik **Periksa**, pilih kondisi, lalu **Selesaikan**. Pilihan perlu perbaikan langsung menutup ruangan dari booking baru.
4. Ruangan mendadak tidak bisa dipakai? Buka bookingnya, pilih ruangan pengganti, isi alasan, klik **Pindahkan**.
5. Ruangan yang sudah diperbaiki dibuka lagi lewat **Ruangan**, tombol **Buka Kembali**.

**Jadwal Ruangan** menampilkan semua ruangan dalam satu hari, jam 07.00 sampai 21.00, dikelompokkan menurut tipe.

## 16. Admin Protokol

1. Buka **Kegiatan**, klik **Kegiatan Baru**. Isi nama, jenis, waktu, peserta, dan tempat, lalu klik **Ajukan**.
2. Sambil menunggu persetujuan, siapkan susunan acara (**Isi Susunan Standar** mengisinya otomatis), daftar tamu, dan tugas petugas.
3. Setelah disetujui, ruangannya otomatis dibooking dan petugas bisa melihat tugasnya.
4. Klik **Cetak Susunan Acara** bila perlu.
5. Setelah acara, isi jumlah yang hadir dan ringkasan hasil, lalu klik **Selesaikan Kegiatan**. Semua tugas harus selesai lebih dulu.

Mengubah jadwal atau tempat setelah disetujui membuat kegiatan diajukan ulang ke pejabat.

## 17. Admin Perjalanan Dinas

1. Buka **Permohonan** di kelompok Perjalanan Dinas, klik **Periksa**.
2. Isi jabatan, NIP, tingkat biaya, penginapan, dan transport tiap peserta. Uang harian dan batas hotel dihitung otomatis dari tarif daerah tujuan.
3. Simpan untuk meneruskan ke Kepala Bagian, atau isi alasan dan klik **Kembalikan ke Pemohon**.

Setelah disetujui, surat tugas terbit dengan nomor otomatis dan uangnya masuk ke daftar Bendahara.

## 18. Auditor

Buka **Laporan Pemeriksaan**. Ada laporan persuratan, peminjaman aset, ATK, kendaraan, ruangan, dan perjalanan dinas. Lima di antaranya punya tombol **Unduh CSV**. Auditor tidak bisa mengubah data apa pun.

## 19. Super Admin

| Pekerjaan | Menu | Langkah |
|---|---|---|
| Membuat akun | Kelola User | **Akun Baru**, isi data dan role, tulis dasar pemberian role (misalnya nomor SK), **Buat Akun** |
| Memberi password sementara | Kelola User | Password tampil sekali setelah akun dibuat atau direset. Klik **Salin** dan berikan langsung ke pemiliknya |
| Pegawai pindah atau pensiun | Kelola User | Klik **Nonaktifkan** dan isi alasan. Akun tidak dihapus supaya riwayatnya utuh |
| Mengubah keterangan role | Kelola Role | Klik **Kelola** |
| Mencari siapa mengubah apa | Audit Log | Saring menurut bagian dan tanggal. Bisa diunduh sebagai CSV |
| Menangani kejadian keamanan | Keamanan Siber | Klik **Tangani**, isi hasil dan tindakan. Alamat IP mencurigakan bisa diblokir |

Auditor tidak boleh merangkap role lain. Bendahara tidak boleh merangkap Kepala Bagian atau Kasubbag.

## 20. Kalau ada masalah

| Yang terjadi | Penyebab | Yang dilakukan |
|---|---|---|
| Terlalu banyak percobaan gagal | Salah password 5 kali | Tunggu 5 menit |
| Akun belum punya akses | Role belum diberikan atau masa berlakunya habis | Hubungi Super Admin |
| Akun ini sudah dinonaktifkan | Akun ditutup | Hubungi Super Admin |
| Diminta ganti password terus | Password sementara atau sudah 180 hari | Buat password baru |
| Halaman 403 | Anda tidak punya hak membuka halaman itu | Cek akun yang dipakai, atau minta role yang sesuai |
| Menu pengajuan tidak ada | Role Anda memang tidak memakai menu itu | Lihat bagian 3 |
| Pengajuan ini sudah diproses | Orang lain sudah memutuskan lebih dulu | Muat ulang halaman |
| Lampiran ditolak | Lebih dari 10 MB, lebih dari 5 berkas, atau jenisnya tidak didukung | Kecilkan atau ubah jenis berkasnya |
| Tidak bisa berangkat | Belum harinya, mobil sedang dipakai, atau ada perjalanan yang belum ditutup | Baca pesannya, hubungi Admin Kendaraan |
| Tiba-tiba keluar sendiri | Tidak ada aktivitas 2 jam, atau password diganti di perangkat lain | Masuk lagi |
