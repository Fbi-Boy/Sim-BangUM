# 00 Dasar

Cara kerja aplikasi dari satu klik sampai halaman tampil. Materi lain memakai istilah dari sini.

## Cara membaca materi ini

Tiap materi domain disusun sama:

1. **Letak**: menunya di mana, siapa yang bisa membuka, dan berkas kodenya apa.
2. **Alur**: gambar perpindahan status.
3. **Langkah demi langkah**: tombol yang ditekan, fungsi yang jalan, kolom database yang berubah, dan ke mana lanjutnya.
4. **Kode penting**: potongan kode asli beserta penjelasannya.
5. **Hubungan** ke domain lain.
6. **Kapan ditolak**, **daftar alamat**, dan **cara menguji**.

Nama fungsi bisa diklik. `TaskController::depart()` berarti fungsi `depart` di berkas `TaskController.php`.

## Perjalanan satu klik

Contoh: pengemudi menekan **Mulai Berangkat**.

![Dari klik sampai halaman tampil](../gambar/dasar-perjalanan-klik.png)

*Gambar: Dari klik sampai halaman tampil.*

| Bagian | Pertanyaan yang dijawab | Letak kode |
|---|---|---|
| Route | Alamat ini ditangani fungsi apa? | [`routes/web.php`](../../routes/web.php) dan berkas lain di folder `routes/` |
| Middleware | Boleh lewat atau tidak? | [`bootstrap/app.php`](../../bootstrap/app.php), folder `app/Http/Middleware` |
| Controller | Apa yang dikerjakan? | folder `app/Http/Controllers` |
| Support | Aturan yang dipakai beberapa controller | folder `app/Support` |
| Model | Data ini hubungannya ke mana, statusnya apa? | folder `app/Models` |
| View | Tampilannya bagaimana? | folder `resources/views` |

## Isi folder

| Folder | Isinya |
|---|---|
| `app/Http/Controllers/Admin/<Modul>` | Halaman admin tiap modul |
| `app/Http/Controllers/Pegawai` | Pengajuan sendiri dan disposisi |
| `app/Http/Controllers/Pejabat` | Persetujuan, disposisi, review |
| `app/Http/Controllers/Pengemudi` | Tugas dan struk pengemudi |
| `app/Http/Controllers/Shared` | Dashboard, profil, pencarian, unduhan lampiran |
| `app/Http/Controllers/SuperAdmin` | Akun, role, audit log, keamanan |
| `app/Models` | Satu berkas untuk satu tabel |
| `app/Support` | Aturan bersama: persetujuan, stok, jadwal, biaya, dashboard |
| `config/travel.php`, `config/vehicles.php`, `config/bmd.php` | Tarif, standar, dan kode lokasi |
| `database/migrations` | Riwayat perubahan struktur tabel |
| `resources/views/components` | Potongan tampilan yang dipakai ulang |
| `tests/Feature` | Tes otomatis per alur |

Nama folder view mengikuti folder controller. `Admin/Kendaraan/VehicleController` memakai view di `resources/views/admin/kendaraan/vehicles`.

## Route

Semua dimulai dari [`routes/web.php`](../../routes/web.php). Berkas itu memuat berkas lain menurut penggunanya.

| Berkas | Awalan alamat | Yang boleh masuk |
|---|---|---|
| [`routes/auth.php`](../../routes/auth.php) | `/login`, `/password` | Tamu, dan akun yang sedang masuk |
| [`routes/shared.php`](../../routes/shared.php) | `/dashboard`, `/profile`, `/dispositions` | Semua akun aktif |
| [`routes/pegawai.php`](../../routes/pegawai.php) | `/pegawai` | Menurut menu pengajuan yang boleh dipakai |
| [`routes/pejabat.php`](../../routes/pejabat.php) | `/pejabat` | Kepala Bagian, Kasubbag, Super Admin |
| [`routes/pengemudi.php`](../../routes/pengemudi.php) | `/pengemudi` | Pengemudi |
| [`routes/auditor.php`](../../routes/auditor.php) | `/auditor` | Auditor |
| [`routes/super-admin.php`](../../routes/super-admin.php) | `/admin/users`, `/admin/roles`, dan lainnya | Super Admin |
| `routes/admin/*.php` | `/admin/<modul>` | Super Admin dan admin modul itu |

Route modul admin dibuat dengan perulangan di bagian bawah `web.php`. Satu baris daftar berisi nama, alamat, dan role. Menambah modul baru cukup menambah satu baris di situ dan satu berkas di `routes/admin`.

Kode memanggil nama route, bukan alamatnya. `route('pengemudi.tasks.depart', $task)` menghasilkan `/pengemudi/tasks/5/depart`. Untuk melihat semua route:

```
php artisan route:list --path=pengemudi
```

## Middleware

Dijalankan berurutan sebelum controller. Didaftarkan di [`bootstrap/app.php`](../../bootstrap/app.php).

| Middleware | Tugasnya | Berlaku di |
|---|---|---|
| [`DetectThreats::handle()`](../../app/Http/Middleware/DetectThreats.php#L13) | Menolak IP yang diblokir, mencatat permintaan mencurigakan | Semua permintaan |
| [`SecurityHeaders::handle()`](../../app/Http/Middleware/SecurityHeaders.php#L11) | Menambah header keamanan browser | Semua halaman |
| [`IgnoreArrayFilters::handle()`](../../app/Http/Middleware/IgnoreArrayFilters.php#L15) | Membuang filter pencarian yang dikirim sebagai array | Semua halaman |
| [`EnsureAccountIsUsable::handle()`](../../app/Http/Middleware/EnsureAccountIsUsable.php#L13) | Mengeluarkan akun nonaktif, memaksa ganti password dan lengkapi profil | Semua halaman |
| `auth` | Harus login. Bawaan Laravel | Semua selain halaman masuk |
| [`EnsureAccountIsActive::handle()`](../../app/Http/Middleware/EnsureAccountIsActive.php#L12) | Harus punya minimal satu role aktif | Halaman umum |
| [`EnsureRole::handle()`](../../app/Http/Middleware/EnsureRole.php#L11) | Harus punya salah satu role yang disebut | Halaman admin, pejabat, pengemudi, auditor |
| `can:submit-request` | Menu pengajuan ini boleh dipakai role Anda? | Halaman Pengajuan Saya |
| `password.confirm` | Minta password lagi | Perubahan akun dan role |

Aturan `submit-request` didaftarkan di [`AppServiceProvider::boot()`](../../app/Providers/AppServiceProvider.php#L31), daftarnya di [`RequestMenus::for()`](../../app/Support/RequestMenus.php#L40).

## Model dan status

Tiap pengajuan punya kolom `status` berupa kata bahasa Inggris, misalnya `approved`. Yang tampil di layar berasal dari konstanta `STATUS_LABELS` di modelnya, jadi mengganti tulisan cukup di satu tempat.

Beberapa status **tidak disimpan**, melainkan dihitung saat ditampilkan. Contohnya "Perlu Diperiksa" pada booking: datanya masih `approved` atau `ready`, tetapi jadwalnya sudah lewat.

Dari [`RoomBooking::scopeWithStatus()`](../../app/Models/RoomBooking.php#L67):

```php
public function scopeWithStatus(Builder $query, ?string $status): Builder
{
    return match (true) {
        $status === 'check' => $query->holding()->where('ends_at', '<=', now()),
        $status === 'approved', $status === 'ready' => $query->where('status', $status)->where('ends_at', '>', now()),
        isset(self::STATUS_LABELS[$status]) => $query->where('status', $status),
        default => $query,
    };
}
```

Keuntungannya, tidak perlu ada pekerjaan terjadwal yang mengubah status setiap malam.

## Transaksi dan kunci baris

Pola ini muncul di hampir semua perubahan status:

```php
DB::transaction(function () use ($loan) {
    $loan = AssetLoan::lockForUpdate()->findOrFail($loan->id);
    if ($loan->status !== 'approved') {
        return 'Peminjaman harus disetujui pejabat dulu.';
    }
    // ubah data
});
```

- `DB::transaction` membuat semua perubahan berhasil bersama atau batal bersama.
- `lockForUpdate` mengunci baris itu, jadi dua orang yang menekan tombol bersamaan diproses bergantian.
- Data dibaca ulang lalu statusnya diperiksa lagi **di dalam** kunci. Orang kedua mendapat pesan bahwa pengajuannya sudah diproses.

## Kode yang dipakai bersama

| Kebutuhan | Fungsi | Dipakai oleh |
|---|---|---|
| Menyetujui atau menolak | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) | Inbox Persetujuan. Lihat [materi 03](03-persetujuan.md) |
| Menyimpan lampiran | [`RequestDocuments::store()`](../../app/Support/RequestDocuments.php#L40) | Hampir semua form dengan lampiran |
| Siapa boleh membuka lampiran | [`RequestDocuments::isVisibleTo()`](../../app/Support/RequestDocuments.php#L61) | Unduhan lampiran pengajuan |
| Mencatat aktivitas | [`ActivityLogger::log()`](../../app/Support/ActivityLogger.php#L11) | Perubahan di semua modul |
| Menyusun riwayat di halaman detail | [`RecordHistory::for()`](../../app/Support/RecordHistory.php#L37) | Komponen `x-history` |
| Angka di sidebar | [`TaskCounts::queries()`](../../app/Support/TaskCounts.php#L45) | Sidebar dan notifikasi dashboard |
| Pencarian bar atas | [`GlobalSearch::results()`](../../app/Support/GlobalSearch.php#L34) | `/search` |

Dua perintah query buatan sendiri ada di [`AppServiceProvider::boot()`](../../app/Providers/AppServiceProvider.php#L31):

- `searchSimbu(['kolom', 'relasi.kolom'])` membaca `?q=` dari alamat lalu mencari di semua kolom itu.
- `paginateSimbu()` membagi halaman sesuai `?per_page=`, pilihannya 5, 10, 25, 50, 100.

## Lampiran

Semua lampiran, dari modul mana pun, masuk ke tabel `documents`. Kolom `documentable_type` dan `documentable_id` menunjuk pemiliknya. Model yang bisa punya lampiran memakai [`HasDocuments::documents()`](../../app/Models/Concerns/HasDocuments.php#L10).

Dari [`RequestDocuments::store()`](../../app/Support/RequestDocuments.php#L40):

```php
public static function store(Model $model, Request $request, ?string $folder = null): void
{
    foreach ($request->file('documents', []) as $file) {
        $model->documents()->create([
            'title' => $file->getClientOriginalName(),
            'disk' => 'local',
            'path' => $file->store(($folder ?? 'requests/'.self::type($model)).'/'.$model->id, 'local'),
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size_bytes' => $file->getSize(),
            'uploaded_by_user_id' => $request->user()->id,
        ]);
    }
}
```

Berkasnya disimpan di disk `local`, di luar folder publik. Tidak ada alamat langsung ke berkas, jadi setiap unduhan lewat controller yang memeriksa hak akses.

## Tampilan

Kerangka halaman ada di [`layouts.app`](../../resources/views/layouts/app.blade.php), sidebar di [`layouts.sidebar`](../../resources/views/layouts/sidebar.blade.php), dan gaya umum di [`layouts.ui`](../../resources/views/layouts/ui.blade.php). Komponen dipanggil dengan awalan `x-`:

| Komponen | Gunanya |
|---|---|
| [`resources/views/components/page-head.blade.php`](../../resources/views/components/page-head.blade.php) | Kepala halaman |
| [`resources/views/components/stat-cards.blade.php`](../../resources/views/components/stat-cards.blade.php) | Deretan kartu angka di atas tabel |
| [`resources/views/components/table-head.blade.php`](../../resources/views/components/table-head.blade.php) | Bar di atas tabel: filter, pencarian, dan tombol |
| [`resources/views/components/table-foot.blade.php`](../../resources/views/components/table-foot.blade.php) | Kaki tabel: jumlah baris dan pindah halaman |
| [`resources/views/components/history.blade.php`](../../resources/views/components/history.blade.php) | Riwayat satu data |
| [`resources/views/components/attachments.blade.php`](../../resources/views/components/attachments.blade.php) | Daftar lampiran |
| [`resources/views/components/button.blade.php`](../../resources/views/components/button.blade.php) | Tombol dengan gaya seragam |

## Menjalankan tes

```
php artisan test --compact
php artisan test --compact tests/Feature/VehicleFlowTest.php
```

Tes memakai database sementara, jadi data Anda tidak tersentuh. Nama tiap tes adalah kalimat yang menjelaskan perilakunya, sehingga daftar tes enak dibaca sebagai ringkasan aturan.
