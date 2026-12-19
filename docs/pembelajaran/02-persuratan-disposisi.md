# 02 Persuratan dan disposisi

Surat datang, dibagi sebagai tugas, dikerjakan, lalu ditutup. Ini domain dengan alur paling panjang.

## Letak

| | |
|---|---|
| Menu admin | Persuratan: **Surat Masuk**, **Surat Keluar**, **Pantau Disposisi** |
| Menu pejabat | Tugas & Persetujuan: **Surat Menunggu Disposisi**, **Persetujuan Surat Keluar**, **Review Hasil** |
| Menu penerima | Tugas & Persetujuan: **Disposisi Saya**, **Riwayat Disposisi** |
| Route | [`routes/admin/persuratan.php`](../../routes/admin/persuratan.php), [`routes/pejabat.php`](../../routes/pejabat.php), [`routes/shared.php`](../../routes/shared.php) |
| Controller | [`app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php), [`app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php), [`app/Http/Controllers/Pejabat/DispositionController.php`](../../app/Http/Controllers/Pejabat/DispositionController.php), [`app/Http/Controllers/Pejabat/DispositionReviewController.php`](../../app/Http/Controllers/Pejabat/DispositionReviewController.php), [`app/Http/Controllers/Pegawai/MyDispositionController.php`](../../app/Http/Controllers/Pegawai/MyDispositionController.php) |
| Aturan | [`app/Support/DispositionHierarchy.php`](../../app/Support/DispositionHierarchy.php), [`app/Support/DispositionProgress.php`](../../app/Support/DispositionProgress.php) |
| Tabel | `incoming_letters`, `outgoing_letters`, `letter_dispositions`, `letter_disposition_updates` |

## Alur surat masuk

![Siapa melakukan apa pada surat masuk](../gambar/surat-masuk-urutan.png)

*Gambar: Siapa melakukan apa pada surat masuk.*

| Tombol | Fungsi | Yang berubah | Lanjut ke |
|---|---|---|---|
| **Simpan Surat** | [`IncomingLetterController::store()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L43) | Baris baru di `incoming_letters`, status `registered`. Lampiran di `documents` | Halaman detail |
| **Teruskan Surat** | [`IncomingLetterController::forwardToHead()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L109) | `directed_to_user_id`, `forwarded_at`, status `awaiting_direction` | Menu Kepala Bagian |
| **Kirim Disposisi** | [`DispositionController::storeFromLetter()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L54) | Satu baris `letter_dispositions` per penerima, surat `in_process` | Disposisi Saya milik penerima |
| **Simpan Progres** | [`MyDispositionController::updateStatus()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L59) | Status `accepted` atau `in_progress`, catatan di `letter_disposition_updates` | Tetap di halaman itu |
| **Teruskan Disposisi** | [`DispositionController::storeFromParent()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L84) | Disposisi anak dibuat, disposisi ini jadi `delegated` | Disposisi Saya milik bawahan |
| **Kirim Hasil** | [`MyDispositionController::submitResult()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L87) | Status `submitted`, lampiran menempel ke catatan progres | Review Hasil milik pemberi |
| **Setujui & Tutup Tugas** | [`DispositionReviewController::approve()`](../../app/Http/Controllers/Pejabat/DispositionReviewController.php#L43) | Status `approved`, lalu memeriksa induk dan suratnya | Lihat bagian berikutnya |
| **Kembalikan untuk Diperbaiki** | [`DispositionReviewController::reject()`](../../app/Http/Controllers/Pejabat/DispositionReviewController.php#L68) | Status `returned`, alasan dicatat | Kembali ke penerima |
| **Serahkan ke Arsip** | [`IncomingLetterController::archive()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L187) | Surat `archived` | [04 Arsip](04-arsip.md) |

## Disposisi berjenjang

Satu disposisi selalu dari satu orang ke satu orang. Meneruskan ke bawahan berarti membuat baris baru dengan `parent_disposition_id` menunjuk ke disposisi yang diterima. Hasilnya berbentuk pohon.

![Contoh pohon disposisi satu surat](../gambar/disposisi-pohon.png)

*Gambar: Contoh pohon disposisi satu surat.*

Pada contoh ini, disposisi 1 masih menunggu disposisi 4. Suratnya belum selesai karena disposisi 1 belum disetujui.

![Status satu disposisi](../gambar/disposisi-status.png)

*Gambar: Status satu disposisi.*

Disposisi yang belum selesai juga bisa dibatalkan pemberinya, dan turunannya ikut batal ([`DispositionProgress::cancel()`](../../app/Support/DispositionProgress.php#L14)).

### Siapa boleh mendisposisi ke siapa

Dari [`DispositionHierarchy::subordinateRolesOf()`](../../app/Support/DispositionHierarchy.php#L42):

```php
/** Role yang boleh dituju oleh $user. */
public static function subordinateRolesOf(User $user): array
{
    if ($user->hasRole('super_admin')) {
        return array_merge(['kepala_bagian', 'kasubbag', 'pegawai'], self::OPERATOR_ROLES);
    }
    if ($user->hasRole('kepala_bagian')) {
        return array_merge(['kasubbag', 'pegawai'], self::OPERATOR_ROLES);
    }
    if ($user->hasRole('kasubbag')) {
        return array_merge(['pegawai'], self::OPERATOR_ROLES);
    }

    return [];
}
```

Form hanya menampilkan orang dari [`DispositionHierarchy::recipientsFor()`](../../app/Support/DispositionHierarchy.php#L58), dan [`DispositionController::validated()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L121) memeriksa ulang saat dikirim. Jadi mengubah isi form lewat browser tidak bisa melewati aturan.

### Menutup induk dan surat

Ini fungsi paling penting di domain ini. Dipanggil setiap kali sebuah disposisi disetujui atau dibatalkan.

Dari [`DispositionProgress::afterClosed()`](../../app/Support/DispositionProgress.php#L23):

```php
/** Panggil setelah disposisi disetujui/dibatalkan. Mengembalikan pesan bila induk atau surat ikut berubah. */
public static function afterClosed(LetterDisposition $disposition, int $actorId): ?string
{
    $parent = $disposition->parent;
    if ($parent) {
        if ($parent->status !== LetterDisposition::STATUS_DELEGATED || $parent->hasOpenChildren()) {
            return null;
        }
        if ($parent->allChildrenApproved()) {
            $parent->update(['status' => LetterDisposition::STATUS_SUBMITTED, 'submitted_at' => now()]);
            self::log($parent, $actorId, LetterDisposition::STATUS_SUBMITTED, 'Semua tindak lanjut bawahan selesai. Menunggu review atasan.');

            return 'Semua tindak lanjut selesai dan diteruskan ke atasan untuk direview.';
        }
        $parent->update(['status' => LetterDisposition::STATUS_IN_PROGRESS]);
        self::log($parent, $actorId, LetterDisposition::STATUS_IN_PROGRESS, 'Semua disposisi ke bawahan dibatalkan. Tugas kembali ke penerima.');

        return null;
    }

    $letter = $disposition->incomingLetter;
    if ($letter?->allTopDispositionsApproved()) {
        $letter->update(['status' => IncomingLetter::STATUS_COMPLETED, 'completed_at' => now()]);
        ActivityLogger::log('letter.incoming.completed', $letter, 'Seluruh disposisi selesai.');

        return 'Surat dinyatakan selesai.';
    }
    if ($letter?->status === IncomingLetter::STATUS_IN_PROCESS
        && ! $letter->topDispositions()->where('status', '!=', LetterDisposition::STATUS_CANCELLED)->exists()) {
        $letter->update(['status' => IncomingLetter::STATUS_AWAITING_DIRECTION]);
    }

    return null;
}
```

Cara membacanya:

1. Kalau disposisi ini punya **induk**, periksa saudara-saudaranya. Masih ada yang terbuka berarti berhenti, belum ada yang berubah.
2. Semua saudara disetujui: induknya otomatis `submitted`. Kasubbag tidak perlu mengetik laporan ulang.
3. Semua saudara dibatalkan: induknya kembali ke `in_progress`, jadi Kasubbag mengerjakannya sendiri.
4. Kalau disposisi ini **tidak punya induk**, berarti disposisi pertama. Kalau semua disposisi pertama sudah disetujui, suratnya `completed`.
5. Kalau semua disposisi pertama dibatalkan, suratnya kembali menunggu disposisi.

## Alur surat keluar

| Tombol | Fungsi | Status baru |
|---|---|---|
| **Tambah Surat**, **Buat Balasan** | [`OutgoingLetterController::store()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L63) | `draft` |
| **Ajukan ke Kepala Bagian** | [`OutgoingLetterController::submit()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L116) | `submitted` |
| **Setujui** | [`OutgoingLetterApprovalController::decide()`](../../app/Http/Controllers/Pejabat/OutgoingLetterApprovalController.php#L35) | `approved` |
| **Kembalikan untuk Diperbaiki** | [`OutgoingLetterApprovalController::decide()`](../../app/Http/Controllers/Pejabat/OutgoingLetterApprovalController.php#L35) | `returned`, bisa diubah lalu diajukan lagi |
| **Simpan dan Tandai Terkirim** | [`OutgoingLetterController::send()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L131) | `sent`, nomor surat tersimpan, langsung muncul di daftar siap arsip |

Surat keluar tidak lewat Inbox Persetujuan. Menunya terpisah, **Persetujuan Surat Keluar**, dan hanya untuk Kepala Bagian dan Super Admin.

## Siapa boleh melihat lampiran hasil

Dari [`LetterDisposition::isVisibleTo()`](../../app/Models/LetterDisposition.php#L198):

```php
/** Hasil boleh dilihat pengirim/penerima disposisi ini dan atasan di jenjang atasnya. */
public function isVisibleTo(User $user): bool
{
    for ($disposition = $this; $disposition; $disposition = $disposition->parent) {
        if (in_array((int) $user->id, [(int) $disposition->from_user_id, (int) $disposition->to_user_id], true)) {
            return true;
        }
    }

    return $user->hasAnyRole(['super_admin', 'admin_persuratan', 'auditor']);
}
```

Perulangan `for` berjalan naik dari disposisi ini ke induknya. Jadi Kepala Bagian tetap bisa membuka lampiran pegawai yang dikirim lewat Kasubbag, sedangkan pegawai lain tidak.

## Hubungan

| Ke | Lewat | Keterangan |
|---|---|---|
| Akun | `to_user_id`, `from_user_id`, `directed_to_user_id` | Disposisi ditujukan ke akun, bukan ke unit |
| Arsip | [`Archivable::archiveRecord()`](../../app/Models/Concerns/Archivable.php#L11) | Surat `archived` atau `sent` siap didaftarkan |
| Lampiran | [`HasDocuments::documents()`](../../app/Models/Concerns/HasDocuments.php#L10) | Menempel ke surat dan ke catatan progres |
| Dashboard | [`DispositionSummary::pending()`](../../app/Support/DispositionSummary.php#L14) | Tiap disposisi muncul sebagai notifikasi sendiri |

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Surat diteruskan lagi setelah didisposisikan | [`IncomingLetterController::forwardToHead()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L109) |
| Kepala Bagian lain mendisposisikan surat yang bukan untuknya | [`DispositionController::authorizeLetter()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L170) |
| Tenggat bawahan melewati tenggat dari atasan | [`DispositionController::validated()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L121) |
| Mengirim hasil sebelum menerima atau mengerjakan | [`MyDispositionController::submitResult()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L87) |
| Mengirim hasil saat disposisi bawahan masih terbuka | [`MyDispositionController::submitResult()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L87) |
| Menghapus lampiran surat yang sudah diteruskan | [`IncomingLetterController::deleteDocument()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L174) |
| Menyetujui surat keluar buatan sendiri | [`OutgoingLetterApprovalController::decide()`](../../app/Http/Controllers/Pejabat/OutgoingLetterApprovalController.php#L35) |
| Nomor surat keluar sudah dipakai | [`OutgoingLetterController::send()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L131) |

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/persuratan/incoming-letters` | [`IncomingLetterController::index()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L27) | [`admin.persuratan.incoming-letters.index`](../../resources/views/admin/persuratan/incoming-letters/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/persuratan/incoming-letters` | [`IncomingLetterController::store()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L43) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/persuratan/incoming-letters/create` | [`IncomingLetterController::create()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L38) | [`admin.persuratan.incoming-letters.create`](../../resources/views/admin/persuratan/incoming-letters/create.blade.php) |
| Menyerahkan surat ke petugas arsip | `POST` `/admin/persuratan/incoming-letters/{incomingLetter}/archive` | [`IncomingLetterController::archive()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L187) | kembali ke halaman sebelumnya atau daftar |
| Menghapus lampiran surat masuk | `DELETE` `/admin/persuratan/incoming-letters/{incomingLetter}/documents/{document}` | [`IncomingLetterController::deleteDocument()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L174) | kembali ke halaman sebelumnya atau daftar |
| Mengunduh lampiran surat masuk | `GET` `/admin/persuratan/incoming-letters/{incomingLetter}/documents/{document}/download` | [`IncomingLetterController::downloadDocument()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L136) | unduhan berkas |
| Meneruskan surat ke Kepala Bagian | `POST` `/admin/persuratan/incoming-letters/{incomingLetter}/forward` | [`IncomingLetterController::forwardToHead()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L109) | kembali ke halaman sebelumnya atau daftar |
| Membuka detail | `GET` `/admin/persuratan/incoming-letters/{incoming_letter}` | [`IncomingLetterController::show()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L91) | [`admin.persuratan.incoming-letters.show`](../../resources/views/admin/persuratan/incoming-letters/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/persuratan/incoming-letters/{incoming_letter}` | [`IncomingLetterController::update()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L154) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/admin/persuratan/incoming-letters/{incoming_letter}/edit` | [`IncomingLetterController::edit()`](../../app/Http/Controllers/Admin/Persuratan/IncomingLetterController.php#L145) | [`admin.persuratan.incoming-letters.edit`](../../resources/views/admin/persuratan/incoming-letters/edit.blade.php) |
| Menampilkan daftar | `GET` `/admin/persuratan/outgoing-letters` | [`OutgoingLetterController::index()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L25) | [`admin.persuratan.outgoing-letters.index`](../../resources/views/admin/persuratan/outgoing-letters/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/persuratan/outgoing-letters` | [`OutgoingLetterController::store()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L63) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/persuratan/outgoing-letters/create` | [`OutgoingLetterController::create()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L52) | [`admin.persuratan.outgoing-letters.form`](../../resources/views/admin/persuratan/outgoing-letters/form.blade.php) |
| Menghapus lampiran surat keluar | `DELETE` `/admin/persuratan/outgoing-letters/{outgoingLetter}/documents/{document}` | [`OutgoingLetterController::deleteDocument()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L151) | kembali ke halaman sebelumnya atau daftar |
| Memberi nomor dan menandai terkirim | `POST` `/admin/persuratan/outgoing-letters/{outgoingLetter}/send` | [`OutgoingLetterController::send()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L131) | kembali ke halaman sebelumnya atau daftar |
| Mengajukan surat ke Kepala Bagian | `POST` `/admin/persuratan/outgoing-letters/{outgoingLetter}/submit` | [`OutgoingLetterController::submit()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L116) | kembali ke halaman sebelumnya atau daftar |
| Membuka detail | `GET` `/admin/persuratan/outgoing-letters/{outgoing_letter}` | [`OutgoingLetterController::show()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L85) | [`admin.persuratan.outgoing-letters.show`](../../resources/views/admin/persuratan/outgoing-letters/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/persuratan/outgoing-letters/{outgoing_letter}` | [`OutgoingLetterController::update()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L101) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/admin/persuratan/outgoing-letters/{outgoing_letter}/edit` | [`OutgoingLetterController::edit()`](../../app/Http/Controllers/Admin/Persuratan/OutgoingLetterController.php#L92) | [`admin.persuratan.outgoing-letters.form`](../../resources/views/admin/persuratan/outgoing-letters/form.blade.php) |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Surat yang menunggu disposisi | `GET` `/pejabat/dispositions` | [`DispositionController::index()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L21) | [`pejabat.dispositions.index`](../../resources/views/pejabat/dispositions/index.blade.php) |
| Mengirim disposisi pertama | `POST` `/pejabat/dispositions/letters/{incomingLetter}` | [`DispositionController::storeFromLetter()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L54) | kembali ke halaman sebelumnya atau daftar |
| Form disposisi pertama dari surat | `GET` `/pejabat/dispositions/letters/{incomingLetter}/create` | [`DispositionController::createFromLetter()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L41) | [`pejabat.dispositions.create`](../../resources/views/pejabat/dispositions/create.blade.php) |
| Membatalkan disposisi beserta turunannya | `POST` `/pejabat/dispositions/{disposition}/cancel` | [`DispositionController::cancel()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L111) | kembali ke halaman sebelumnya atau daftar |
| Form meneruskan disposisi | `GET` `/pejabat/dispositions/{disposition}/forward` | [`DispositionController::createFromParent()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L71) | [`pejabat.dispositions.create`](../../resources/views/pejabat/dispositions/create.blade.php) |
| Meneruskan disposisi ke bawahan | `POST` `/pejabat/dispositions/{disposition}/forward` | [`DispositionController::storeFromParent()`](../../app/Http/Controllers/Pejabat/DispositionController.php#L84) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/pejabat/outgoing-letters` | [`OutgoingLetterApprovalController::index()`](../../app/Http/Controllers/Pejabat/OutgoingLetterApprovalController.php#L14) | [`pejabat.outgoing-letters.index`](../../resources/views/pejabat/outgoing-letters/index.blade.php) |
| Membuka detail | `GET` `/pejabat/outgoing-letters/{outgoingLetter}` | [`OutgoingLetterApprovalController::show()`](../../app/Http/Controllers/Pejabat/OutgoingLetterApprovalController.php#L27) | [`admin.persuratan.outgoing-letters.show`](../../resources/views/admin/persuratan/outgoing-letters/show.blade.php) |
| Menyetujui atau mengembalikan surat keluar | `POST` `/pejabat/outgoing-letters/{outgoingLetter}` | [`OutgoingLetterApprovalController::decide()`](../../app/Http/Controllers/Pejabat/OutgoingLetterApprovalController.php#L35) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/pejabat/reviews` | [`DispositionReviewController::index()`](../../app/Http/Controllers/Pejabat/DispositionReviewController.php#L15) | [`pejabat.reviews.index`](../../resources/views/pejabat/reviews/index.blade.php) |
| Membuka detail | `GET` `/pejabat/reviews/{disposition}` | [`DispositionReviewController::show()`](../../app/Http/Controllers/Pejabat/DispositionReviewController.php#L33) | [`pejabat.reviews.show`](../../resources/views/pejabat/reviews/show.blade.php) |
| Menyetujui hasil disposisi | `POST` `/pejabat/reviews/{disposition}/approve` | [`DispositionReviewController::approve()`](../../app/Http/Controllers/Pejabat/DispositionReviewController.php#L43) | kembali ke halaman sebelumnya atau daftar |
| Mengembalikan hasil untuk diperbaiki | `POST` `/pejabat/reviews/{disposition}/reject` | [`DispositionReviewController::reject()`](../../app/Http/Controllers/Pejabat/DispositionReviewController.php#L68) | kembali ke halaman sebelumnya atau daftar |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/dispositions` | [`MyDispositionController::index()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L16) | [`pegawai.my-dispositions.index`](../../resources/views/pegawai/my-dispositions/index.blade.php) |
| Disposisi yang sudah dikirim atau selesai | `GET` `/dispositions/history` | [`MyDispositionController::history()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L21) | [`pegawai.my-dispositions.index`](../../resources/views/pegawai/my-dispositions/index.blade.php) |
| Memantau posisi semua disposisi | `GET` `/dispositions/tracking` | [`DispositionTrackingController::index()`](../../app/Http/Controllers/Admin/Persuratan/DispositionTrackingController.php#L12) | [`admin.persuratan.dispositions.tracking`](../../resources/views/admin/persuratan/dispositions/tracking.blade.php) |
| Membuka detail | `GET` `/dispositions/{disposition}` | [`MyDispositionController::show()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L45) | [`pegawai.my-dispositions.show`](../../resources/views/pegawai/my-dispositions/show.blade.php) |
| Mengunduh lampiran hasil disposisi | `GET` `/dispositions/{disposition}/documents/{document}/download` | [`LetterDocumentController::downloadResult()`](../../app/Http/Controllers/Shared/LetterDocumentController.php#L39) | unduhan berkas |
| Mengirim hasil ke atasan | `POST` `/dispositions/{disposition}/submit` | [`MyDispositionController::submitResult()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L87) | kembali ke halaman sebelumnya atau daftar |
| Mencatat progres | `POST` `/dispositions/{disposition}/update` | [`MyDispositionController::updateStatus()`](../../app/Http/Controllers/Pegawai/MyDispositionController.php#L59) | kembali ke halaman sebelumnya atau daftar |
| Mengunduh lampiran surat masuk (semua yang terlibat) | `GET` `/letters/{incomingLetter}/documents/{document}/download` | [`LetterDocumentController::download()`](../../app/Http/Controllers/Shared/LetterDocumentController.php#L20) | unduhan berkas |
| Mengunduh lampiran surat keluar | `GET` `/outgoing-letters/{outgoingLetter}/documents/{document}/download` | [`LetterDocumentController::downloadOutgoing()`](../../app/Http/Controllers/Shared/LetterDocumentController.php#L49) | unduhan berkas |

## Cara menguji

[`tests/Feature/Disposition/DispositionFlowTest.php`](../../tests/Feature/Disposition/DispositionFlowTest.php) berisi alur penuh Kabag, Kasubbag, pegawai. [`tests/Feature/CorrespondenceFlowTest.php`](../../tests/Feature/CorrespondenceFlowTest.php) berisi surat keluar dan koreksi surat masuk.
