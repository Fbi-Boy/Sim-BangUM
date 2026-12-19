# 03 Persetujuan

Satu inbox dan satu fungsi untuk delapan jenis pengajuan. Semua modul pelaksanaan bergantung pada domain ini.

## Letak

| | |
|---|---|
| Menu | Tugas & Persetujuan: **Inbox Persetujuan** |
| Yang bisa membuka | Kepala Bagian, Kasubbag, Super Admin |
| Route | [`routes/pejabat.php`](../../routes/pejabat.php) |
| Controller | [`app/Http/Controllers/Pejabat/ApprovalInboxController.php`](../../app/Http/Controllers/Pejabat/ApprovalInboxController.php) |
| Aturan | [`app/Support/RequestApproval.php`](../../app/Support/RequestApproval.php) |
| Tampilan | [`pejabat.approvals.inbox`](../../resources/views/pejabat/approvals/inbox.blade.php) |
| Tabel | `approval_logs`, dan tabel pengajuan masing-masing |

## Alur

![Dari tombol Setujui sampai admin modul](../gambar/persetujuan-urutan.png)

*Gambar: Dari tombol Setujui sampai admin modul.*

## Delapan jenis pengajuan

Daftarnya di [`RequestApproval::TYPES`](../../app/Support/RequestApproval.php#L26). Kuncinya dipakai di alamat, misalnya `/pejabat/approvals/asset-loan/12`.

| Jenis | Diputuskan saat | Yang memutuskan | Setelah disetujui |
|---|---|---|---|
| `asset-loan` | `submitted` | Kabag, Kasubbag | Admin Inventaris menyerahkan. [05](05-inventaris.md) |
| `stock-request` | `submitted` | Kabag, Kasubbag | Jumlah disetujui diisi sama dengan yang diminta. [05](05-inventaris.md) |
| `vehicle-request` | `submitted` | Kabag, Kasubbag | Admin Kendaraan menugaskan. [07](07-kendaraan.md) |
| `vehicle-expense` | `verified` | Kabag, Kasubbag | Bendahara membayar. [08](08-keuangan.md) |
| `room-booking` | `submitted` | Kabag, Kasubbag | Admin Fasilitas menyiapkan. [09](09-fasilitas.md) |
| `event` | `submitted` | Kabag, Kasubbag | Ruangan dibooking otomatis. [10](10-protokol.md) |
| `cash-request` | `submitted` | Kabag | Bendahara membayar. [08](08-keuangan.md) |
| `travel-request` | `verified` | Kabag | Surat tugas terbit, uang masuk ke Bendahara. [11](11-perjalanan-dinas.md) |

Super Admin bisa memutuskan semuanya. Biaya kendaraan dan perjalanan dinas menunggu status `verified`, karena admin harus memeriksa bukti atau menghitung biayanya lebih dulu.

## Kode penting

### Memutuskan

Dari [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82):

```php
/** Simpan keputusan. Mengembalikan pesan kesalahan, atau null bila berhasil. */
public static function decide(string $type, int $id, User $user, bool $approve, ?string $note): ?string
{
    if (! self::canDecide($type, $user)) {
        return 'Pengajuan uang dan perjalanan dinas hanya bisa diputuskan Kepala Bagian.';
    }

    return DB::transaction(function () use ($type, $id, $user, $approve, $note) {
        $model = self::TYPES[$type]::lockForUpdate()->findOrFail($id);
        if ($model->status !== self::pendingStatus($model::class)) {
            return 'Pengajuan ini sudah diproses.';
        }
        if (self::isInvolved($model, $user)) {
            return 'Anda tidak bisa memutuskan pengajuan yang Anda buat atau periksa sendiri. Minta pejabat lain atau Super Admin.';
        }
        if ($approve && ($problem = self::problem($model))) {
            return $problem;
        }

        $status = $approve ? 'approved' : 'rejected';
        $model->update(['status' => $status] + ($approve
            ? ['approved_by' => $user->id, 'approved_at' => now()]
            : ['rejection_reason' => $note]));
        if ($approve && $model instanceof StockRequest) {
            foreach ($model->items as $item) {
                $item->update(['approved_quantity' => $item->requested_quantity]);
            }
        }
        if ($approve && $model instanceof Event) {
            $model->reserveRoom($user);
        }
        if ($approve && $model instanceof OfficialTravelRequest) {
            $model->issueAssignment($user);
        }
        self::log($model, $user, $status, $note);

        return null;
    });
}
```

Cara membacanya:

1. `canDecide` memeriksa role. Uang dan perjalanan dinas hanya untuk Kepala Bagian.
2. `self::TYPES[$type]::lockForUpdate()` mengubah kata `asset-loan` menjadi model `AssetLoan`, lalu mengunci barisnya.
3. Status diperiksa di dalam kunci. Kalau pejabat lain lebih dulu, hasilnya "sudah diproses".
4. `isInvolved` menolak pemohon, pemeriksa biaya, dan peserta perjalanan.
5. `problem` hanya dipanggil saat menyetujui. Menolak tidak memerlukan pemeriksaan itu.
6. Setelah status berubah, tiga jenis punya akibat tambahan: ATK, kegiatan, dan perjalanan dinas.
7. Fungsi mengembalikan teks bila gagal dan `null` bila berhasil. Controller tinggal menampilkannya.

### Siapa yang dianggap terlibat

Dari [`RequestApproval::isInvolved()`](../../app/Support/RequestApproval.php#L53):

```php
/** Pemohon, pemeriksa bukti biaya, dan peserta perjalanan tidak boleh ikut memutuskan. */
public static function isInvolved(Model $model, User $user): bool
{
    return (int) $model->requester_user_id === (int) $user->id
        || ($model instanceof VehicleExpense && (int) $model->verified_by_user_id === (int) $user->id)
        || ($model instanceof OfficialTravelRequest && ((int) $model->verified_by_user_id === (int) $user->id || $model->participants->contains('user_id', $user->id)));
}
```

Semua model pengajuan bisa dibaca lewat `requester_user_id`. `Event` dan `VehicleExpense` sebenarnya memakai nama kolom lain (`coordinator_user_id`, `recorded_by_user_id`), jadi modelnya menyediakan nama itu sebagai atribut tiruan, lihat [`Event::requesterUserId()`](../../app/Models/Event.php#L42).

### Pemeriksaan sebelum setuju

[`RequestApproval::problem()`](../../app/Support/RequestApproval.php#L136) memeriksa keadaan **saat ini**, bukan saat pengajuan dibuat:

| Jenis | Yang diperiksa |
|---|---|
| ATK | Stok tiap barang cukup |
| Peminjaman aset | Aset tidak rusak atau dihapuskan, jadwal tidak bentrok |
| Booking | Jadwal belum lewat, ruangan aktif, tidak bentrok |
| Kegiatan | Belum lewat, dan ruangannya lolos pemeriksaan booking |
| Perjalanan dinas | Tanggal berangkat belum lewat |

### Membatalkan setelah disetujui

[`RequestApproval::cancel()`](../../app/Support/RequestApproval.php#L122) dipakai admin modul saat pengajuan tidak bisa dilaksanakan, misalnya barang hilang. Hanya untuk yang sudah disetujui, wajib dengan alasan, dan tercatat di `approval_logs` sebagai `cancelled`.

## Menambah jenis pengajuan baru

1. Pastikan modelnya punya `status`, `requester_user_id`, `approved_by`, `approved_at`, dan `rejection_reason`.
2. Tambahkan ke [`RequestApproval::TYPES`](../../app/Support/RequestApproval.php#L26).
3. Tambahkan admin modulnya ke [`RequestDocuments::MODULE_ADMINS`](../../app/Support/RequestDocuments.php#L17), supaya ia bisa membuka lampiran.
4. Tambahkan judul dan rincian yang tampil di inbox lewat [`RecordLabel::title()`](../../app/Support/RecordLabel.php#L44) dan [`RecordLabel::detail()`](../../app/Support/RecordLabel.php#L62).
5. Kalau perlu pemeriksaan khusus, tambahkan di [`RequestApproval::problem()`](../../app/Support/RequestApproval.php#L136).
6. Tambahkan nama jenisnya di [`RoleDashboard::APPROVAL_LABELS`](../../app/Support/RoleDashboard.php#L201).

## Hubungan

| Ke | Lewat |
|---|---|
| Audit log | [`RequestApproval::log()`](../../app/Support/RequestApproval.php#L178) menulis dua catatan: `approval_logs` untuk riwayat data itu, `activity_logs` untuk audit |
| Riwayat di halaman detail | [`RecordHistory::decisions()`](../../app/Support/RecordHistory.php#L80) membaca `approval_logs` |
| Angka di sidebar | [`RequestApproval::pendingCount()`](../../app/Support/RequestApproval.php#L74) |
| Notifikasi dashboard | [`RequestApproval::pendingItems()`](../../app/Support/RequestApproval.php#L65) |

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Inbox semua pengajuan yang menunggu | `GET` `/pejabat/approvals` | [`ApprovalInboxController::index()`](../../app/Http/Controllers/Pejabat/ApprovalInboxController.php#L20) | [`pejabat.approvals.inbox`](../../resources/views/pejabat/approvals/inbox.blade.php) |
| Menyetujui atau menolak pengajuan | `POST` `/pejabat/approvals/{type}/{id}` | [`ApprovalInboxController::decide()`](../../app/Http/Controllers/Pejabat/ApprovalInboxController.php#L39) | kembali ke halaman sebelumnya atau daftar |
| Mengunduh lampiran pengajuan | `GET` `/requests/documents/{document}/download` | [`RequestDocumentController::download()`](../../app/Http/Controllers/Shared/RequestDocumentController.php#L16) | unduhan berkas |

## Cara menguji

[`tests/Feature/ApprovalFlowTest.php`](../../tests/Feature/ApprovalFlowTest.php). Bacalah `pejabat_cannot_decide_own_request` dan `conflicting_schedules_are_refused` lebih dulu.
