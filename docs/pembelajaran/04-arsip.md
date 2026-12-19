# 04 Arsip

Surat yang sudah tuntas didaftarkan, disimpan selama masa aktifnya, lalu ditentukan nasib akhirnya.

## Letak

| | |
|---|---|
| Menu | Arsip: **Surat Siap Diarsipkan**, **Daftar Arsip**, **Klasifikasi** |
| Yang bisa membuka | Petugas Arsip, Super Admin |
| Route | [`routes/admin/arsip.php`](../../routes/admin/arsip.php) |
| Controller | [`app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php), [`app/Http/Controllers/Admin/Arsip/ArchiveClassificationController.php`](../../app/Http/Controllers/Admin/Arsip/ArchiveClassificationController.php) |
| Model | [`app/Models/ArchiveRecord.php`](../../app/Models/ArchiveRecord.php), [`app/Models/ArchiveClassification.php`](../../app/Models/ArchiveClassification.php) |
| Tabel | `archive_records`, `archive_classifications` |

## Alur

![Perjalanan satu arsip](../gambar/arsip-status.png)

*Gambar: Perjalanan satu arsip.*

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Daftarkan** | [`ArchiveRecordController::create()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L62) dengan `?source=incoming-12` | Belum ada. Form terisi dari data surat |
| **Simpan** | [`ArchiveRecordController::store()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L77) | Baris baru, `archive_code`, `retention_until` terhitung |
| **Ubah Arsip** | [`ArchiveRecordController::update()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L112) | Data diubah, masa simpan dihitung ulang |
| **Simpan Permanen**, **Catat sebagai Dimusnahkan** | [`ArchiveRecordController::dispose()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L129) | `archive_status`, `disposed_at`, `disposal_reference` |

## Kode penting

### Dari mana daftar "siap arsip" berasal

Dari [`Archivable::scopeReadyForArchive()`](../../app/Models/Concerns/Archivable.php#L17):

```php
/** Surat yang sudah tuntas tetapi belum didaftarkan petugas arsip. */
public function scopeReadyForArchive($query)
{
    return $query->where('status', self::ARCHIVE_READY_STATUS)->whereDoesntHave('archiveRecord');
}
```

Dua syaratnya: statusnya sudah tuntas, dan belum ada arsip yang menunjuk ke surat itu. `ARCHIVE_READY_STATUS` berbeda per model: `archived` untuk surat masuk, `sent` untuk surat keluar. Begitu didaftarkan, surat itu hilang sendiri dari daftar tanpa perlu diberi tanda.

### Kunci sumber

Alamat form membawa `?source=incoming-12`. [`ArchiveRecordController::findSource()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L189) memecahnya menjadi jenis dan nomor, lalu mencari **hanya** di antara surat yang siap. Surat yang belum tuntas atau sudah didaftarkan orang lain tidak akan ditemukan.

### Masa simpan

Dari [`ArchiveRecord::refreshRetention()`](../../app/Models/ArchiveRecord.php#L62):

```php
/** Retensi dihitung dari tanggal dokumen, atau tanggal didaftarkan bila kosong. */
public function refreshRetention(): void
{
    $months = $this->classification()->value('retention_active_months');
    $start = Carbon::parse($this->record_date ?? $this->created_at ?? now());
    $this->retention_until = $months ? $start->addMonthsNoOverflow((int) $months) : null;
}
```

Hitungannya mulai dari tanggal dokumen, bukan tanggal didaftarkan. Klasifikasi tanpa lama simpan menghasilkan `null`, artinya tidak pernah habis.

Status "Habis Masa Aktif" tidak disimpan. [`ArchiveRecord::isDue()`](../../app/Models/ArchiveRecord.php#L85) menghitungnya tiap kali ditampilkan.

## Hubungan

| Ke | Lewat |
|---|---|
| Persuratan | `source_type` dan `source_id`, hubungan [`ArchiveRecord::source()`](../../app/Models/ArchiveRecord.php#L48) |
| Lampiran | Arsip menampilkan lampirannya sendiri dan lampiran surat asalnya, lihat [`ArchiveRecordController::download()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L154) |

Arsip tidak menyalin berkas surat. Ia menunjuk ke surat asalnya, sehingga tidak ada dua versi.

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Menetapkan nasib akhir sebelum masa aktif habis | [`ArchiveRecordController::dispose()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L129) |
| Memusnahkan tanpa nomor berita acara | [`ArchiveRecordController::dispose()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L129) |
| Keputusan berbeda dari ketentuan klasifikasi | [`ArchiveRecordController::dispose()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L129) |
| Mengubah arsip yang nasibnya sudah ditetapkan | [`ArchiveRecord::isEditable()`](../../app/Models/ArchiveRecord.php#L80) |
| Memakai klasifikasi nonaktif untuk arsip baru | [`ArchiveRecordController::validated()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L216) |

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/arsip/classifications` | [`ArchiveClassificationController::index()`](../../app/Http/Controllers/Admin/Arsip/ArchiveClassificationController.php#L16) | [`admin.arsip.classifications.index`](../../resources/views/admin/arsip/classifications/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/arsip/classifications` | [`ArchiveClassificationController::store()`](../../app/Http/Controllers/Admin/Arsip/ArchiveClassificationController.php#L33) | kembali ke halaman sebelumnya atau daftar |
| Menyimpan perubahan | `PUT` `/admin/arsip/classifications/{classification}` | [`ArchiveClassificationController::update()`](../../app/Http/Controllers/Admin/Arsip/ArchiveClassificationController.php#L41) | kembali ke halaman sebelumnya atau daftar |
| Daftar surat yang siap diarsipkan | `GET` `/admin/arsip/ready-letters` | [`ArchiveRecordController::ready()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L43) | [`admin.arsip.records.ready`](../../resources/views/admin/arsip/records/ready.blade.php) |
| Menampilkan daftar | `GET` `/admin/arsip/records` | [`ArchiveRecordController::index()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L23) | [`admin.arsip.records.index`](../../resources/views/admin/arsip/records/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/arsip/records` | [`ArchiveRecordController::store()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L77) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/arsip/records/create` | [`ArchiveRecordController::create()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L62) | [`admin.arsip.records.form`](../../resources/views/admin/arsip/records/form.blade.php) |
| Membuka detail | `GET` `/admin/arsip/records/{record}` | [`ArchiveRecordController::show()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L100) | [`admin.arsip.records.show`](../../resources/views/admin/arsip/records/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/arsip/records/{record}` | [`ArchiveRecordController::update()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L112) | kembali ke halaman sebelumnya atau daftar |
| Menetapkan nasib akhir arsip | `POST` `/admin/arsip/records/{record}/dispose` | [`ArchiveRecordController::dispose()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L129) | kembali ke halaman sebelumnya atau daftar |
| Menghapus lampiran arsip | `DELETE` `/admin/arsip/records/{record}/documents/{document}` | [`ArchiveRecordController::deleteDocument()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L164) | kembali ke halaman sebelumnya atau daftar |
| Mengunduh lampiran arsip | `GET` `/admin/arsip/records/{record}/download/{document}` | [`ArchiveRecordController::download()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L154) | unduhan berkas |
| Membuka form ubah | `GET` `/admin/arsip/records/{record}/edit` | [`ArchiveRecordController::edit()`](../../app/Http/Controllers/Admin/Arsip/ArchiveRecordController.php#L107) | [`admin.arsip.records.form`](../../resources/views/admin/arsip/records/form.blade.php) |

## Cara menguji

[`tests/Feature/ArchiveFlowTest.php`](../../tests/Feature/ArchiveFlowTest.php)
