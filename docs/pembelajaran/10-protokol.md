# 10 Protokol

Merencanakan kegiatan resmi: persetujuan, ruangan, susunan acara, tamu, petugas, sampai laporan.

## Letak

| | |
|---|---|
| Menu admin | Protokol: **Kegiatan** |
| Menu petugas | Tugas & Persetujuan: **Tugas Kegiatan**, muncul hanya bila ada tugas |
| Yang bisa membuka | Admin Protokol dan Super Admin. Petugas hanya melihat tugasnya |
| Route | [`routes/admin/protokol.php`](../../routes/admin/protokol.php), [`routes/shared.php`](../../routes/shared.php) |
| Controller | [`app/Http/Controllers/Admin/Protokol/EventController.php`](../../app/Http/Controllers/Admin/Protokol/EventController.php), [`app/Http/Controllers/Admin/Protokol/EventAgendaController.php`](../../app/Http/Controllers/Admin/Protokol/EventAgendaController.php), [`app/Http/Controllers/Admin/Protokol/EventGuestController.php`](../../app/Http/Controllers/Admin/Protokol/EventGuestController.php), [`app/Http/Controllers/Admin/Protokol/EventTaskController.php`](../../app/Http/Controllers/Admin/Protokol/EventTaskController.php), [`app/Http/Controllers/Pegawai/MyEventTaskController.php`](../../app/Http/Controllers/Pegawai/MyEventTaskController.php) |
| Aturan | [`app/Support/EventRundown.php`](../../app/Support/EventRundown.php), [`app/Models/Event.php`](../../app/Models/Event.php) |
| Tabel | `events`, `event_agendas`, `event_guests`, `event_tasks` |

## Alur

![Status kegiatan](../gambar/protokol-status.png)

*Gambar: Status kegiatan.*

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Ajukan** | [`EventController::store()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L41) | `events` baru, `submitted` |
| **Isi Susunan Standar** | [`EventAgendaController::fill()`](../../app/Http/Controllers/Admin/Protokol/EventAgendaController.php#L34) | `event_agendas` terisi sesuai jenis kegiatan |
| **Tambah** tamu | [`EventGuestController::store()`](../../app/Http/Controllers/Admin/Protokol/EventGuestController.php#L14) | `event_guests`, urutan duduk dari kelompok jabatannya |
| **Tambah** tugas | [`EventTaskController::store()`](../../app/Http/Controllers/Admin/Protokol/EventTaskController.php#L14) | `event_tasks`. Petugas belum melihatnya sebelum disetujui |
| **Setujui** | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) lalu [`Event::reserveRoom()`](../../app/Models/Event.php#L140) | `approved`, `room_bookings` baru yang langsung `approved` |
| **Tandai Selesai** (petugas) | [`MyEventTaskController::complete()`](../../app/Http/Controllers/Pegawai/MyEventTaskController.php#L29) | Tugas `completed`, catatan hasil |
| **Selesaikan Kegiatan** | [`EventController::complete()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L119) | `completed`, jumlah hadir, laporan |

## Kode penting

### Ruangan dibooking otomatis

Dari [`Event::reserveRoom()`](../../app/Models/Event.php#L140):

```php
/** Kegiatan yang disetujui langsung memegang ruangannya, lalu masuk daftar persiapan admin fasilitas. */
public function reserveRoom(User $official): void
{
    if (! $this->room_id) {
        return;
    }
    $booking = RoomBooking::create([
        'booking_number' => RoomBooking::nextNumber(), 'room_id' => $this->room_id, 'requester_user_id' => $this->coordinator_user_id,
        'purpose' => mb_substr('Kegiatan: '.$this->title, 0, 250), 'needs' => $this->needs, 'attendee_count' => $this->attendee_count ?? 1,
        'starts_at' => $this->starts_at, 'ends_at' => $this->ends_at, 'status' => 'approved', 'approved_by' => $official->id, 'approved_at' => now(),
    ]);
    $this->update(['room_booking_id' => $booking->id]);
}
```

Booking langsung berstatus `approved`, karena pejabat sudah menyetujui kegiatannya. Admin Fasilitas tinggal menyiapkan. Kegiatan di luar kantor tidak punya `room_id`, jadi fungsinya berhenti di baris pertama.

### Jadwal diubah setelah disetujui

Dari [`EventController::update()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L72):

```php
/** Perubahan jadwal atau tempat harus disetujui ulang karena ruangan dan kehadiran pejabat ikut berubah. */
public function update(Request $request, Event $event): RedirectResponse
{
    $data = $this->validated($request);

    return DB::transaction(function () use ($request, $event, $data) {
        $event = Event::with('roomBooking')->lockForUpdate()->findOrFail($event->id);
        if (! $event->isEditable()) {
            return redirect()->route('admin.protokol.events.show', $event)->with('error', 'Kegiatan ini tidak bisa diubah lagi.');
        }
        $oldStart = $event->starts_at->copy();
        $lostRoom = $event->roomProblem() !== null;
        $event->fill($data);
        $moved = $lostRoom || $event->isDirty(['starts_at', 'ends_at', 'room_id', 'location', 'attendee_count']);
        $reapprove = $event->status === 'rejected' || ($event->status === 'approved' && $moved);
        $event->save();
        $this->shiftPlan($event, (int) $oldStart->diffInMinutes($event->starts_at));
        if ($reapprove) {
            $event->releaseRoom('Jadwal atau tempat kegiatan diubah');
            $event->update(['status' => 'submitted', 'approved_by' => null, 'approved_at' => null, 'rejection_reason' => null]);
        }
        RequestDocuments::store($event, $request);
        ActivityLogger::log('event.updated', $event, $event->title.($reapprove ? ' diajukan ulang' : ' diperbarui'));

        return redirect()->route('admin.protokol.events.show', $event)
            ->with('success', $reapprove ? 'Perubahan disimpan dan diajukan ulang ke pejabat.' : 'Perubahan disimpan.');
    });
}
```

1. `isDirty([...])` memeriksa apakah waktu, tempat, atau jumlah peserta berubah. Mengubah pakaian atau keterangan tidak memerlukan persetujuan ulang.
2. `shiftPlan` menggeser susunan acara dan tenggat tugas sebanyak selisih jam mulainya.
3. Kalau perlu persetujuan ulang, booking lama dibatalkan dan status kembali `submitted`.

### Susunan standar

Dari [`EventRundown::fill()`](../../app/Support/EventRundown.php#L24):

```php
public static function fill(Event $event): void
{
    $items = self::TEMPLATES[$event->event_type] ?? self::TEMPLATES['default'];
    $total = (int) $event->starts_at->diffInMinutes($event->ends_at);
    $fixed = array_sum(array_column($items, 1));
    $time = $event->starts_at->copy();

    foreach ($items as $index => [$title, $minutes]) {
        // Acara yang terlalu singkat dibagi rata.
        $length = $total <= $fixed ? intdiv($total, count($items)) : ($minutes ?: $total - $fixed);
        $end = $index === array_key_last($items) ? $event->ends_at->copy() : $time->copy()->addMinutes($length);
        $event->agendas()->create(['sequence_number' => $index + 1, 'agenda_title' => $title, 'starts_at' => $time, 'ends_at' => $end]);
        $time = $end->copy();
    }
}
```

Templatnya di [`EventRundown::TEMPLATES`](../../app/Support/EventRundown.php#L17). Menit 0 berarti acara pokok, yang mendapat semua sisa waktu. Acara terakhir selalu berakhir tepat di jam selesai.

### Siapa yang melihat tugas

Dari [`EventTask::scopeReleasedTo()`](../../app/Models/EventTask.php#L28):

```php
/** Tugas dari kegiatan yang sudah disetujui atau selesai. Sebelum itu petugas belum perlu bekerja. */
public function scopeReleasedTo(Builder $query, User $user): Builder
{
    return $query->where('assigned_to_user_id', $user->id)->whereHas('event', fn ($q) => $q->whereIn('status', ['approved', 'completed']));
}
```

Satu aturan ini dipakai di tiga tempat: menu sidebar, halaman tugas, dan hak membuka lampiran kegiatan.

## Hubungan

| Ke | Lewat |
|---|---|
| Fasilitas | `room_booking_id`, [`Event::reserveRoom()`](../../app/Models/Event.php#L140), [`Event::releaseRoom()`](../../app/Models/Event.php#L153) |
| Persetujuan | Jenis `event`. Pembuat kegiatan dianggap pemohon, [`Event::requesterUserId()`](../../app/Models/Event.php#L42) |
| Akun | Petugas adalah akun pegawai atau admin modul, [`EventController::staff()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L153) |

Kalau Admin Fasilitas membatalkan ruangannya, halaman kegiatan menampilkan peringatan dari [`Event::roomProblem()`](../../app/Models/Event.php#L132) dan tempatnya harus dipilih ulang.

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Ruangan terlalu kecil atau sudah dipakai | [`EventController::validated()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L173) dan [`RequestApproval::problem()`](../../app/Support/RequestApproval.php#L136) |
| Mengubah kegiatan yang sudah mulai | [`Event::isEditable()`](../../app/Models/Event.php#L93) |
| Membatalkan kegiatan yang sudah lewat | [`EventController::cancel()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L100) |
| Menutup kegiatan saat masih ada tugas terbuka | [`EventController::complete()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L119) |

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/protokol/events` | [`EventController::index()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L22) | [`admin.protokol.events.index`](../../resources/views/admin/protokol/events/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/protokol/events` | [`EventController::store()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L41) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/protokol/events/create` | [`EventController::create()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L36) | [`admin.protokol.events.form`](../../resources/views/admin/protokol/events/form.blade.php) |
| Membuka detail | `GET` `/admin/protokol/events/{event}` | [`EventController::show()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L56) | [`admin.protokol.events.show`](../../resources/views/admin/protokol/events/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/protokol/events/{event}` | [`EventController::update()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L72) | kembali ke halaman sebelumnya atau daftar |
| Menyimpan data baru | `POST` `/admin/protokol/events/{event}/agendas` | [`EventAgendaController::store()`](../../app/Http/Controllers/Admin/Protokol/EventAgendaController.php#L14) | kembali ke halaman sebelumnya atau daftar |
| Mengisi susunan acara standar | `POST` `/admin/protokol/events/{event}/agendas/fill` | [`EventAgendaController::fill()`](../../app/Http/Controllers/Admin/Protokol/EventAgendaController.php#L34) | kembali ke halaman sebelumnya atau daftar |
| Menghapus | `DELETE` `/admin/protokol/events/{event}/agendas/{agenda}` | [`EventAgendaController::destroy()`](../../app/Http/Controllers/Admin/Protokol/EventAgendaController.php#L45) | kembali ke halaman sebelumnya atau daftar |
| Membatalkan kegiatan | `POST` `/admin/protokol/events/{event}/cancel` | [`EventController::cancel()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L100) | kembali ke halaman sebelumnya atau daftar |
| Mengisi laporan dan menutup kegiatan | `POST` `/admin/protokol/events/{event}/complete` | [`EventController::complete()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L119) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/admin/protokol/events/{event}/edit` | [`EventController::edit()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L66) | [`admin.protokol.events.form`](../../resources/views/admin/protokol/events/form.blade.php) |
| Menyimpan data baru | `POST` `/admin/protokol/events/{event}/guests` | [`EventGuestController::store()`](../../app/Http/Controllers/Admin/Protokol/EventGuestController.php#L14) | kembali ke halaman sebelumnya atau daftar |
| Menyimpan perubahan | `PUT` `/admin/protokol/events/{event}/guests/{guest}` | [`EventGuestController::update()`](../../app/Http/Controllers/Admin/Protokol/EventGuestController.php#L26) | kembali ke halaman sebelumnya atau daftar |
| Menghapus | `DELETE` `/admin/protokol/events/{event}/guests/{guest}` | [`EventGuestController::destroy()`](../../app/Http/Controllers/Admin/Protokol/EventGuestController.php#L34) | kembali ke halaman sebelumnya atau daftar |
| Mencetak susunan acara | `GET` `/admin/protokol/events/{event}/print` | [`EventController::print()`](../../app/Http/Controllers/Admin/Protokol/EventController.php#L142) | [`admin.protokol.events.print`](../../resources/views/admin/protokol/events/print.blade.php) |
| Menyimpan data baru | `POST` `/admin/protokol/events/{event}/tasks` | [`EventTaskController::store()`](../../app/Http/Controllers/Admin/Protokol/EventTaskController.php#L14) | kembali ke halaman sebelumnya atau daftar |
| Menghapus | `DELETE` `/admin/protokol/events/{event}/tasks/{task}` | [`EventTaskController::destroy()`](../../app/Http/Controllers/Admin/Protokol/EventTaskController.php#L40) | kembali ke halaman sebelumnya atau daftar |
| Menandai tugas selesai mewakili petugas | `POST` `/admin/protokol/events/{event}/tasks/{task}/complete` | [`EventTaskController::complete()`](../../app/Http/Controllers/Admin/Protokol/EventTaskController.php#L29) | kembali ke halaman sebelumnya atau daftar |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/event-tasks` | [`MyEventTaskController::index()`](../../app/Http/Controllers/Pegawai/MyEventTaskController.php#L15) | [`pegawai.event-tasks.index`](../../resources/views/pegawai/event-tasks/index.blade.php) |
| Menandai tugas kegiatan selesai | `POST` `/event-tasks/{task}/complete` | [`MyEventTaskController::complete()`](../../app/Http/Controllers/Pegawai/MyEventTaskController.php#L29) | kembali ke halaman sebelumnya atau daftar |

## Cara menguji

[`tests/Feature/EventFlowTest.php`](../../tests/Feature/EventFlowTest.php)
