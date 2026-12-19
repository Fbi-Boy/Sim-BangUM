# Dokumentasi SIM-BangUM

SIM-BangUM adalah aplikasi web untuk pekerjaan Bagian Umum: surat, arsip, barang, kendaraan, uang, ruangan, kegiatan, dan perjalanan dinas. Dokumentasinya dibagi tiga, sesuai kebutuhan pembaca.

| Berkas | Isinya | Dibaca oleh |
|---|---|---|
| [01-guide-book.md](01-guide-book.md) | Cara memakai aplikasi dan alur kerja tiap role | Semua pengguna |
| [02-project.md](02-project.md) | Tentang project, role, user story, alur, ERD, kamus database | Pengelola project dan pengembang |
| [pembelajaran/](pembelajaran/00-dasar.md) | Penjelasan kode per domain: letak fungsi, asal data, alurnya | Pengembang |

## Materi pembelajaran

Mulai dari nomor 00, karena materi lain memakai istilah dari sana. Setelah itu urutannya bebas.

| Materi | Domain |
|---|---|
| [00 Dasar](pembelajaran/00-dasar.md) | Perjalanan satu klik, isi folder, route, middleware, kode yang dipakai bersama |
| [01 Akun dan keamanan](pembelajaran/01-akun-keamanan.md) | Login, password, role, audit log, keamanan siber |
| [02 Persuratan dan disposisi](pembelajaran/02-persuratan-disposisi.md) | Surat masuk, disposisi berjenjang, surat keluar |
| [03 Persetujuan](pembelajaran/03-persetujuan.md) | Inbox pejabat untuk semua jenis pengajuan |
| [04 Arsip](pembelajaran/04-arsip.md) | Pendaftaran arsip, masa simpan, nasib akhir |
| [05 Inventaris](pembelajaran/05-inventaris.md) | Aset, peminjaman, ATK, kartu stok |
| [06 BMD](pembelajaran/06-bmd.md) | Barang milik daerah, KIBAR, KIR, laporan semester |
| [07 Kendaraan](pembelajaran/07-kendaraan.md) | Permohonan, penugasan, perjalanan, biaya |
| [08 Keuangan](pembelajaran/08-keuangan.md) | Uang panjar, penggantian uang, pembayaran, LPJ |
| [09 Fasilitas](pembelajaran/09-fasilitas.md) | Ruangan, booking, jadwal |
| [10 Protokol](pembelajaran/10-protokol.md) | Kegiatan, susunan acara, tamu, petugas |
| [11 Perjalanan dinas](pembelajaran/11-perjalanan-dinas.md) | Biaya per orang, surat tugas, LPJ |
| [12 Dashboard dan laporan](pembelajaran/12-dashboard-laporan.md) | Dashboard tiap role, notifikasi, laporan auditor |

## Cara membuka di VS Code

Buka berkasnya, lalu tekan `Ctrl+Shift+V`. Gambar dan tabel akan tampil rapi, dan nama fungsi bisa diklik untuk melompat ke baris kodenya.

Nomor baris pada tautan mengikuti kode saat dokumen ini dibuat. Kalau kodenya sudah berubah, cari nama fungsinya dengan `Ctrl+F`.

Cara memasang aplikasi ada di [`INSTALL.md`](../INSTALL.md).
