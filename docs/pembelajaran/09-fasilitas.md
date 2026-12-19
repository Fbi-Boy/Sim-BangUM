# 09 Fasilitas

Ruangan dibooking, disiapkan, dipakai, lalu diperiksa.

## Letak

| | |
|---|---|
| Menu admin | Fasilitas: **Ruangan**, **Booking**, **Jadwal Ruangan** |
| Menu pemohon | Pengajuan Saya: **Booking Ruangan** |
| Yang bisa membuka | Admin Fasilitas dan Super Admin. Pemohon lewat menu pengajuan |
| Route | [`routes/admin/fasilitas.php`](../../routes/admin/fasilitas.php), [`routes/pegawai.php`](../../routes/pegawai.php) |
| Controller | [`app/Http/Controllers/Admin/Fasilitas/RoomController.php`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php), [`app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php), [`app/Http/Controllers/Pegawai/RoomBookingRequestController.php`](../../app/Http/Controllers/Pegawai/RoomBookingRequestController.php) |
| Aturan | [`app/Support/RoomTimeline.php`](../../app/Support/RoomTimeline.php), [`app/Models/RoomBooking.php`](../../app/Models/RoomBooking.php) |
| Tabel | `rooms`, `room_bookings` |

## Alur

![Status booking ruangan](../gambar/fasilitas-booking.png)

*Gambar: Status booking ruangan.*

Pemohon bisa membatalkan selama jadwalnya belum mulai. Admin bisa membatalkan booking yang sudah disetujui, dengan alasan.

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Ajukan** | [`RoomBookingRequestController::store()`](../../app/Http/Controllers/Pegawai/RoomBookingRequestController.php#L37) | `room_bookings` baru, `submitted` |
| **Setujui** | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) | `approved`, ruangan terkunci untuk jadwal itu |
| **Tandai Siap** | [`RoomBookingController::prepare()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L43) | `ready`, `prepared_by_user_id` |
| **Pindahkan** | [`RoomBookingController::move()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L60) | `room_id` baru, status kembali `approved` supaya ruangan baru disiapkan |
| **Selesaikan** | [`RoomBookingController::complete()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L81) | `completed`, kondisi. Ruangan ditutup bila perlu perbaikan |
| **Buka Kembali** | [`RoomController::reopen()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L68) | Ruangan `active` lagi |

## Kode penting

### Kapan ruangan dianggap terpakai

Hanya booking `approved` dan `ready` yang memegang jadwal ([`RoomBooking::HOLDING_STATUSES`](../../app/Models/RoomBooking.php#L28)). Dua pengajuan yang belum diputuskan boleh bertumpuk. Pejabat yang memilih, dan yang kedua otomatis tidak bisa disetujui.

Dari [`RoomBooking::conflict()`](../../app/Models/RoomBooking.php#L78):

```php
/** Booking lain yang sudah memegang ruangan ini pada jadwal yang sama. */
public function conflict(?int $roomId = null): ?self
{
    return self::where('room_id', $roomId ?? $this->room_id)->whereKeyNot($this->id)->holding()->overlapping($this->starts_at, $this->ends_at)->first();
}
```

Dari [`RoomBooking::scopeOverlapping()`](../../app/Models/RoomBooking.php#L62):

```php
public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
{
    return $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
}
```

Rumusnya: booking lain mulai sebelum yang ini selesai, dan selesai setelah yang ini mulai. Booking 08.00 sampai 10.00 dan 10.00 sampai 12.00 tidak bentrok, karena tandanya `<` dan `>`, bukan `<=`.

Pemeriksaan dilakukan dua kali: saat diajukan, supaya pemohon langsung tahu, dan saat disetujui, karena keadaan bisa berubah di antaranya.

### Pindah ruangan

Dari [`RoomBookingController::freeRooms()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L119):

```php
private function freeRooms(RoomBooking $booking)
{
    return Room::where('status', 'active')->whereKeyNot($booking->room_id)->where('capacity', '>=', $booking->attendee_count)
        ->whereDoesntHave('bookings', fn ($q) => $q->holding()->overlapping($booking->starts_at, $booking->ends_at))
        ->orderBy('capacity')->get();
}
```

Pilihan penggantinya hanya ruangan aktif, cukup besar, dan kosong pada jadwal itu, diurutkan dari yang terkecil. Persetujuan tidak perlu diulang karena waktu dan keperluannya tetap.

### Jadwal satu hari

[`RoomTimeline::__construct()`](../../app/Support/RoomTimeline.php#L25) menyusun garis waktu pukul 07.00 sampai 21.00. Booking yang bertumpuk diberi baris sendiri supaya tidak saling menutupi:

Dari [`RoomTimeline::lanes()`](../../app/Support/RoomTimeline.php#L75):

```php
/**
 * Booking yang jamnya bertumpuk (misalnya dua pengajuan yang belum diputuskan) diberi baris sendiri supaya tidak saling menutupi.
 *
 * @param  Collection<int, RoomBooking>  $bookings
 * @return array{lanes: int, bars: list<array{booking: RoomBooking, start: int, end: int, lane: int}>}
 */
private function lanes(Collection $bookings): array
{
    $ends = [];
    $bars = [];
    foreach ($bookings as $booking) {
        $start = min($this->minute($booking->starts_at), self::minutes() - self::MIN_MINUTES);
        $end = max($this->minute($booking->ends_at), $start + self::MIN_MINUTES);
        $lane = 0;
        while (($ends[$lane] ?? 0) > $start) {
            $lane++;
        }
        $ends[$lane] = $end;
        $bars[] = compact('booking', 'start', 'end', 'lane');
    }

    return ['lanes' => max(1, count($ends)), 'bars' => $bars];
}
```

`$ends[$lane]` menyimpan kapan baris itu kosong lagi. Booking berikutnya menempati baris pertama yang sudah kosong. Posisi dan lebarnya dihitung dalam menit sejak jam buka.

## Hubungan

| Ke | Lewat |
|---|---|
| Protokol | Kegiatan membuat booking sendiri, [`Event::reserveRoom()`](../../app/Models/Event.php#L140). Kalau ruangannya dipindah, tempat kegiatan ikut berubah, [`Event::place()`](../../app/Models/Event.php#L126) |
| BMD | Ruangan yang sama dipakai untuk penempatan barang dan KIR |
| Persetujuan | Jenis `room-booking`, lihat [03](03-persetujuan.md) |

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Peserta melebihi kapasitas, ruangan bentrok atau tidak aktif | [`RoomBookingRequestController::store()`](../../app/Http/Controllers/Pegawai/RoomBookingRequestController.php#L37) |
| Menyetujui jadwal yang sudah lewat | [`RequestApproval::problem()`](../../app/Support/RequestApproval.php#L136) |
| Memindahkan booking yang sudah mulai | [`RoomBookingController::move()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L60) |
| Menyelesaikan sebelum acara mulai | [`RoomBookingController::complete()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L81) |
| Menandai ruangan tidak dipakai lagi saat masih ada booking | [`RoomController::update()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L51) |

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/fasilitas/bookings` | [`RoomBookingController::index()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L17) | [`admin.fasilitas.bookings.index`](../../resources/views/admin/fasilitas/bookings/index.blade.php) |
| Membuka detail | `GET` `/admin/fasilitas/bookings/{booking}` | [`RoomBookingController::show()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L32) | [`admin.fasilitas.bookings.show`](../../resources/views/admin/fasilitas/bookings/show.blade.php) |
| Memeriksa ruangan dan menutup booking | `POST` `/admin/fasilitas/bookings/{booking}/complete` | [`RoomBookingController::complete()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L81) | kembali ke halaman sebelumnya atau daftar |
| Memindahkan booking ke ruangan lain | `POST` `/admin/fasilitas/bookings/{booking}/move` | [`RoomBookingController::move()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L60) | kembali ke halaman sebelumnya atau daftar |
| Menandai ruangan siap dipakai | `POST` `/admin/fasilitas/bookings/{booking}/prepare` | [`RoomBookingController::prepare()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L43) | kembali ke halaman sebelumnya atau daftar |
| Membatalkan booking yang sudah disetujui | `POST` `/admin/fasilitas/bookings/{booking}/reject` | [`RoomBookingController::reject()`](../../app/Http/Controllers/Admin/Fasilitas/RoomBookingController.php#L102) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/admin/fasilitas/rooms` | [`RoomController::index()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L17) | [`admin.fasilitas.rooms.index`](../../resources/views/admin/fasilitas/rooms/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/fasilitas/rooms` | [`RoomController::store()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L38) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/fasilitas/rooms/create` | [`RoomController::create()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L33) | [`admin.fasilitas.rooms.form`](../../resources/views/admin/fasilitas/rooms/form.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/fasilitas/rooms/{room}` | [`RoomController::update()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L51) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/admin/fasilitas/rooms/{room}/edit` | [`RoomController::edit()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L46) | [`admin.fasilitas.rooms.form`](../../resources/views/admin/fasilitas/rooms/form.blade.php) |
| Membuka kembali ruangan yang selesai dirawat | `POST` `/admin/fasilitas/rooms/{room}/reopen` | [`RoomController::reopen()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L68) | kembali ke halaman sebelumnya atau daftar |
| Garis waktu semua ruangan dalam satu hari | `GET` `/admin/fasilitas/schedule` | [`RoomController::schedule()`](../../app/Http/Controllers/Admin/Fasilitas/RoomController.php#L80) | [`admin.fasilitas.schedule`](../../resources/views/admin/fasilitas/schedule.blade.php) |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/pegawai/room-bookings` | [`RoomBookingRequestController::index()`](../../app/Http/Controllers/Pegawai/RoomBookingRequestController.php#L17) | [`pegawai.room-bookings.index`](../../resources/views/pegawai/room-bookings/index.blade.php) |
| Menyimpan data baru | `POST` `/pegawai/room-bookings` | [`RoomBookingRequestController::store()`](../../app/Http/Controllers/Pegawai/RoomBookingRequestController.php#L37) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/pegawai/room-bookings/create` | [`RoomBookingRequestController::create()`](../../app/Http/Controllers/Pegawai/RoomBookingRequestController.php#L28) | [`pegawai.room-bookings.create`](../../resources/views/pegawai/room-bookings/create.blade.php) |
| Pemohon membatalkan booking sendiri | `POST` `/pegawai/room-bookings/{roomBooking}/cancel` | [`RoomBookingRequestController::cancel()`](../../app/Http/Controllers/Pegawai/RoomBookingRequestController.php#L75) | kembali ke halaman sebelumnya atau daftar |
| Membuka detail | `GET` `/pegawai/room-bookings/{room_booking}` | [`RoomBookingRequestController::show()`](../../app/Http/Controllers/Pegawai/RoomBookingRequestController.php#L69) | kembali ke halaman sebelumnya atau daftar |

## Cara menguji

[`tests/Feature/RoomBookingFlowTest.php`](../../tests/Feature/RoomBookingFlowTest.php) dan [`tests/Feature/RoomTimelineTest.php`](../../tests/Feature/RoomTimelineTest.php).
