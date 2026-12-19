# 07 Kendaraan

Dua alur dalam satu modul: **perjalanan** (permohonan sampai mobil kembali) dan **biaya** (struk sampai dibayar).

## Letak

| | |
|---|---|
| Menu admin | Kendaraan: **Kendaraan**, **Permohonan**, **Pengemudi**, **BBM & Biaya**, **Laporan Kendaraan** |
| Menu pengemudi | Tugas & Persetujuan: **Tugas Saya**, **BBM & Biaya** |
| Menu pemohon | Pengajuan Saya: **Kendaraan** |
| Route | [`routes/admin/kendaraan.php`](../../routes/admin/kendaraan.php), [`routes/pengemudi.php`](../../routes/pengemudi.php), [`routes/pegawai.php`](../../routes/pegawai.php) |
| Controller admin | [`app/Http/Controllers/Admin/Kendaraan/VehicleController.php`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php), [`app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php`](../../app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php), [`app/Http/Controllers/Admin/Kendaraan/DriverController.php`](../../app/Http/Controllers/Admin/Kendaraan/DriverController.php), [`app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php) |
| Controller pengemudi | [`app/Http/Controllers/Pengemudi/TaskController.php`](../../app/Http/Controllers/Pengemudi/TaskController.php), [`app/Http/Controllers/Pengemudi/ExpenseController.php`](../../app/Http/Controllers/Pengemudi/ExpenseController.php) |
| Aturan | [`app/Support/VehicleSchedule.php`](../../app/Support/VehicleSchedule.php), [`app/Support/VehicleExpenseRecorder.php`](../../app/Support/VehicleExpenseRecorder.php), [`config/vehicles.php`](../../config/vehicles.php) |
| Tabel | `vehicles`, `vehicle_requests`, `vehicle_assignments`, `vehicle_usage_logs`, `vehicle_expenses`, `driver_licenses` |

## Alur perjalanan

Ada tiga status yang bergerak bersama: permohonan, penugasan, dan mobil.

![Permohonan, penugasan, dan status mobil](../gambar/kendaraan-urutan.png)

*Gambar: Permohonan, penugasan, dan status mobil.*

| Tombol | Fungsi | Permohonan | Penugasan | Mobil |
|---|---|---|---|---|
| **Kirim Pengajuan** | [`VehicleRequestController::store()`](../../app/Http/Controllers/Pegawai/VehicleRequestController.php#L31) | `submitted` | belum ada | tetap |
| **Setujui** | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) | `approved` | belum ada | tetap |
| **Tugaskan** | [`VehicleRequestController::assign()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php#L66) | `assigned` | `assigned` | tetap |
| **Saya Terima Tugas Ini** | [`TaskController::confirm()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L49) | `assigned` | `confirmed` | tetap |
| **Kembalikan ke Admin** | [`TaskController::decline()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L67) | kembali `approved` | `declined` | tetap |
| **Mulai Berangkat** | [`TaskController::depart()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L83) | `assigned` | `departed` | `in_use` |
| **Selesai** | [`TaskController::returnTrip()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L120) | `completed` | `returned` | `available` atau `maintenance` |

Satu permohonan hanya punya satu baris penugasan. Saat pengemudi mengembalikan tugas lalu admin menugaskan orang lain, baris yang sama diperbarui (`updateOrCreate`).

## Alur biaya

![Biaya kendaraan dari struk sampai dibayar](../gambar/kendaraan-biaya.png)

*Gambar: Biaya kendaraan dari struk sampai dibayar.*

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Kirim Bukti** (pengemudi) | [`ExpenseController::store()`](../../app/Http/Controllers/Pengemudi/ExpenseController.php#L36) | Biaya `submitted` |
| **Simpan Catatan** (admin) | [`VehicleExpenseController::store()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L41) | Biaya langsung `verified`, jadwal servis atau pajak mobil ikut diperbarui |
| **Verifikasi**, **Tolak** | [`VehicleExpenseController::decide()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L68) | `verified` atau `rejected`. Km mobil naik saat diverifikasi |
| **Setujui** | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) | `approved` |
| **Sudah Dibayar** | [`VehiclePaymentController::pay()`](../../app/Http/Controllers/Admin/Keuangan/VehiclePaymentController.php#L37) | `paid`, nomor bukti tersimpan. Lihat [08](08-keuangan.md) |

Empat orang berbeda terlibat: pencatat, pemeriksa, penyetuju, pembayar. Bila admin mencatat sendiri, ia sekaligus pencatat dan pemeriksa, sehingga pejabat dan bendahara tetap orang lain.

## Kode penting

### Mobil dan pengemudi mana yang bisa dipakai

Dari [`VehicleSchedule::__construct()`](../../app/Support/VehicleSchedule.php#L17):

```php
public function __construct(private VehicleRequest $request)
{
    $this->overlapping = VehicleAssignment::with('request')
        ->where('vehicle_request_id', '!=', $request->id)
        ->whereIn('status', ['assigned', 'confirmed', 'departed'])
        ->whereHas('request', fn ($q) => $q->where('status', 'assigned'))
        ->where('planned_start_at', '<', $request->ends_at)
        ->where('planned_end_at', '>', $request->starts_at)
        ->get();
}
```

Konstruktor mengambil semua penugasan lain yang waktunya bertumpuk dengan permohonan ini. Rumus tumpang tindihnya: mulai sebelum yang ini selesai, **dan** selesai setelah yang ini mulai.

Dari [`VehicleSchedule::vehicleProblem()`](../../app/Support/VehicleSchedule.php#L28):

```php
public function vehicleProblem(Vehicle $vehicle): ?string
{
    if (in_array($vehicle->status, ['maintenance', 'retired'], true)) {
        return $vehicle->statusLabel();
    }
    if ($vehicle->category !== 'operational') {
        return Vehicle::CATEGORY_LABELS[$vehicle->category];
    }
    if ($vehicle->passenger_capacity && $this->request->passenger_count > $vehicle->passenger_capacity) {
        return "Kapasitas hanya {$vehicle->passenger_capacity} orang";
    }
    if ($vehicle->stnk_expires_on?->lt($this->request->ends_at->copy()->startOfDay())) {
        return 'STNK habis '.$vehicle->stnk_expires_on->format('d/m/Y');
    }

    return $this->clash('vehicle_id', $vehicle->id);
}
```

Fungsi ini mengembalikan alasan, bukan sekadar ya atau tidak. Form memakai alasannya untuk memberi keterangan di pilihan, dan [`VehicleRequestController::assign()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php#L66) memanggilnya lagi saat disimpan. Pengemudi diperiksa dengan cara yang sama: role masih aktif, SIM berlaku, jadwal kosong.

### Berangkat

Dari [`TaskController::depart()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L83):

```php
public function depart(Request $r, VehicleAssignment $task): RedirectResponse
{
    abort_unless($task->driver_user_id === $r->user()->id, 403);
    $data = $r->validate(['odometer_start' => 'required|numeric|max:9999999|min:'.$task->vehicle->odometer], [
        'odometer_start.min' => 'Km awal tidak boleh lebih kecil dari catatan terakhir mobil ('.Vehicle::km($task->vehicle->odometer).').',
    ]);

    $error = DB::transaction(function () use ($r, $task, $data) {
        $vehicle = Vehicle::lockForUpdate()->findOrFail($task->vehicle_id);
        $task = VehicleAssignment::lockForUpdate()->findOrFail($task->id);
        if ($task->status !== 'confirmed' || $task->request?->status !== 'assigned') {
            return 'Konfirmasi dulu.';
        }
        if (now()->lt($task->planned_start_at->copy()->startOfDay())) {
            return 'Belum hari keberangkatan ('.$task->planned_start_at->format('d/m/Y').').';
        }
        if ($task->planned_end_at->isPast()) {
            return 'Jadwal perjalanan sudah lewat. Hubungi admin kendaraan.';
        }
        if ($vehicle->status !== 'available') {
            return "Mobil belum bisa dipakai, statusnya {$vehicle->statusLabel()}. Hubungi admin kendaraan.";
        }
        if (VehicleAssignment::where('driver_user_id', $r->user()->id)->where('status', 'departed')->exists()) {
            return 'Selesaikan dulu perjalanan Anda yang masih berjalan.';
        }
        $task->update(['status' => 'departed', 'actual_start_at' => now(), 'odometer_start' => $data['odometer_start']]);
        VehicleUsageLog::create(['vehicle_assignment_id' => $task->id, 'recorded_by_user_id' => $r->user()->id, 'event_type' => 'departure', 'happened_at' => now(), 'odometer' => $data['odometer_start']]);
        $vehicle->update(['status' => 'in_use', 'odometer' => $data['odometer_start']]);
        ActivityLogger::log('driver.assignment.departed', $task, 'Km awal: '.$data['odometer_start']);

        return null;
    });

    return $error ? back()->with('error', $error) : back()->with('success', 'Perjalanan dimulai.');
}
```

Lima syarat diperiksa di dalam transaksi: sudah dikonfirmasi, sudah harinya, jadwal belum lewat, mobil tersedia, dan pengemudi tidak sedang dalam perjalanan lain. Km awal tidak boleh lebih kecil dari catatan terakhir mobil.

### Km tidak pernah mundur

Dari [`Vehicle::raiseOdometer()`](../../app/Models/Vehicle.php#L89):

```php
/** Km kendaraan tidak pernah mundur. */
public function raiseOdometer(float|string|null $odometer): void
{
    if ($odometer !== null && (float) $odometer > $this->odometer) {
        $this->update(['odometer' => $odometer]);
    }
}
```

Struk lama yang terlambat dimasukkan tidak menurunkan km mobil.

### Pengingat

[`Vehicle::reminders()`](../../app/Models/Vehicle.php#L63) menghitung pajak dan STNK yang tinggal 30 hari, servis yang tinggal 14 hari, atau km servis yang sudah tercapai. Hasilnya mengisi filter **Perlu Perhatian** dan angka di sidebar.

## Hubungan

| Ke | Lewat |
|---|---|
| Persetujuan | Jenis `vehicle-request` dan `vehicle-expense`, lihat [03](03-persetujuan.md) |
| Keuangan | Biaya `approved` muncul di Pembayaran Kendaraan |
| Akun | Pengemudi adalah akun dengan role `pengemudi`. SIM-nya di `driver_licenses`, [`User::driverLicense()`](../../app/Models/User.php#L114) |
| Standar harga | Pagu dan jatah BBM di [`config/vehicles.php`](../../config/vehicles.php) |

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Mobil rusak, STNK habis, kapasitas kurang, jadwal bentrok | [`VehicleSchedule::vehicleProblem()`](../../app/Support/VehicleSchedule.php#L28) |
| SIM habis, bukan pengemudi aktif | [`VehicleSchedule::driverProblem()`](../../app/Support/VehicleSchedule.php#L46) |
| Berangkat sebelum harinya | [`TaskController::depart()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L83) |
| Nomor struk sama dari penyedia dan tanggal yang sama | [`VehicleExpenseRecorder::store()`](../../app/Support/VehicleExpenseRecorder.php#L44) |
| Tanpa struk dan tanpa pernyataan | [`VehicleExpenseRecorder::validate()`](../../app/Support/VehicleExpenseRecorder.php#L21) |
| BBM untuk mobil yang sedang perawatan | [`VehicleExpenseRecorder::store()`](../../app/Support/VehicleExpenseRecorder.php#L44) |
| Memverifikasi bukti sendiri | [`VehicleExpenseController::decide()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L68) |

SIM yang belum dicatat tidak menghalangi penugasan, hanya diberi tanda di pilihan.

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/kendaraan/drivers` | [`DriverController::index()`](../../app/Http/Controllers/Admin/Kendaraan/DriverController.php#L16) | [`admin.kendaraan.drivers.index`](../../resources/views/admin/kendaraan/drivers/index.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/kendaraan/drivers/{driver}` | [`DriverController::update()`](../../app/Http/Controllers/Admin/Kendaraan/DriverController.php#L37) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/admin/kendaraan/expenses` | [`VehicleExpenseController::index()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L22) | [`admin.kendaraan.expenses.index`](../../resources/views/admin/kendaraan/expenses/index.blade.php) |
| Memverifikasi atau menolak bukti biaya | `POST` `/admin/kendaraan/expenses/{expense}/decide` | [`VehicleExpenseController::decide()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L68) | kembali ke halaman sebelumnya atau daftar |
| Mengunduh struk | `GET` `/admin/kendaraan/expenses/{expense}/documents/{document}` | [`VehicleExpenseController::download()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L93) | unduhan berkas |
| Laporan pemeliharaan per semester | `GET` `/admin/kendaraan/reports` | [`VehicleExpenseController::report()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L101) | [`admin.kendaraan.reports.index`](../../resources/views/admin/kendaraan/reports/index.blade.php) |
| Menampilkan daftar | `GET` `/admin/kendaraan/requests` | [`VehicleRequestController::index()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php#L20) | [`admin.kendaraan.requests.index`](../../resources/views/admin/kendaraan/requests/index.blade.php) |
| Membuka detail | `GET` `/admin/kendaraan/requests/{vehicleRequest}` | [`VehicleRequestController::show()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php#L41) | [`admin.kendaraan.requests.show`](../../resources/views/admin/kendaraan/requests/show.blade.php) |
| Menugaskan mobil dan pengemudi | `POST` `/admin/kendaraan/requests/{vehicleRequest}/approve` | [`VehicleRequestController::assign()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php#L66) | kembali ke halaman sebelumnya atau daftar |
| Surat tanggung jawab atau berita acara kembali | `GET` `/admin/kendaraan/requests/{vehicleRequest}/letter` | [`VehicleRequestController::letter()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php#L57) | [`shared.vehicle-letter`](../../resources/views/shared/vehicle-letter.blade.php) |
| Membatalkan permohonan yang sudah disetujui | `POST` `/admin/kendaraan/requests/{vehicleRequest}/reject` | [`VehicleRequestController::cancel()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleRequestController.php#L106) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/admin/kendaraan/vehicles` | [`VehicleController::index()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L23) | [`admin.kendaraan.vehicles.index`](../../resources/views/admin/kendaraan/vehicles/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/kendaraan/vehicles` | [`VehicleController::store()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L43) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/kendaraan/vehicles/create` | [`VehicleController::create()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L38) | [`admin.kendaraan.vehicles.form`](../../resources/views/admin/kendaraan/vehicles/form.blade.php) |
| Membuka detail | `GET` `/admin/kendaraan/vehicles/{vehicle}` | [`VehicleController::show()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L51) | [`admin.kendaraan.vehicles.show`](../../resources/views/admin/kendaraan/vehicles/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/kendaraan/vehicles/{vehicle}` | [`VehicleController::update()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L68) | kembali ke halaman sebelumnya atau daftar |
| Kartu pemeliharaan kendaraan | `GET` `/admin/kendaraan/vehicles/{vehicle}/card` | [`VehicleController::card()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L113) | [`admin.kendaraan.vehicles.card`](../../resources/views/admin/kendaraan/vehicles/card.blade.php) |
| Mengunggah dokumen kendaraan | `POST` `/admin/kendaraan/vehicles/{vehicle}/documents` | [`VehicleController::storeDocument()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L91) | kembali ke halaman sebelumnya atau daftar |
| Mengunduh dokumen kendaraan | `GET` `/admin/kendaraan/vehicles/{vehicle}/documents/{document}` | [`VehicleController::downloadDocument()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L105) | unduhan berkas |
| Membuka form ubah | `GET` `/admin/kendaraan/vehicles/{vehicle}/edit` | [`VehicleController::edit()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleController.php#L63) | [`admin.kendaraan.vehicles.form`](../../resources/views/admin/kendaraan/vehicles/form.blade.php) |
| Mencatat servis, pajak, atau biaya lain | `POST` `/admin/kendaraan/vehicles/{vehicle}/expenses` | [`VehicleExpenseController::store()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L41) | kembali ke halaman sebelumnya atau daftar |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/pengemudi/expenses` | [`ExpenseController::index()`](../../app/Http/Controllers/Pengemudi/ExpenseController.php#L20) | [`pengemudi.expenses.index`](../../resources/views/pengemudi/expenses/index.blade.php) |
| Menyimpan data baru | `POST` `/pengemudi/expenses` | [`ExpenseController::store()`](../../app/Http/Controllers/Pengemudi/ExpenseController.php#L36) | kembali ke halaman sebelumnya atau daftar |
| Mengunduh struk milik sendiri | `GET` `/pengemudi/expenses/{expense}/documents/{document}` | [`ExpenseController::download()`](../../app/Http/Controllers/Pengemudi/ExpenseController.php#L55) | unduhan berkas |
| Menampilkan daftar | `GET` `/pengemudi/tasks` | [`TaskController::index()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L17) | [`pengemudi.tasks.index`](../../resources/views/pengemudi/tasks/index.blade.php) |
| Membuka detail | `GET` `/pengemudi/tasks/{task}` | [`TaskController::show()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L31) | [`pengemudi.tasks.show`](../../resources/views/pengemudi/tasks/show.blade.php) |
| Pengemudi menerima tugas | `POST` `/pengemudi/tasks/{task}/confirm` | [`TaskController::confirm()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L49) | kembali ke halaman sebelumnya atau daftar |
| Pengemudi mengembalikan tugas ke admin | `POST` `/pengemudi/tasks/{task}/decline` | [`TaskController::decline()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L67) | kembali ke halaman sebelumnya atau daftar |
| Mencatat berangkat dan km awal | `POST` `/pengemudi/tasks/{task}/depart` | [`TaskController::depart()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L83) | kembali ke halaman sebelumnya atau daftar |
| Surat tanggung jawab atau berita acara kembali | `GET` `/pengemudi/tasks/{task}/letter` | [`TaskController::letter()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L41) | [`shared.vehicle-letter`](../../resources/views/shared/vehicle-letter.blade.php) |
| Mencatat kembali, km akhir, dan kondisi mobil | `POST` `/pengemudi/tasks/{task}/return` | [`TaskController::returnTrip()`](../../app/Http/Controllers/Pengemudi/TaskController.php#L120) | kembali ke halaman sebelumnya atau daftar |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/pegawai/vehicle-requests` | [`VehicleRequestController::index()`](../../app/Http/Controllers/Pegawai/VehicleRequestController.php#L13) | [`pegawai.vehicle-requests.index`](../../resources/views/pegawai/vehicle-requests/index.blade.php) |
| Menyimpan data baru | `POST` `/pegawai/vehicle-requests` | [`VehicleRequestController::store()`](../../app/Http/Controllers/Pegawai/VehicleRequestController.php#L31) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/pegawai/vehicle-requests/create` | [`VehicleRequestController::create()`](../../app/Http/Controllers/Pegawai/VehicleRequestController.php#L26) | [`pegawai.vehicle-requests.create`](../../resources/views/pegawai/vehicle-requests/create.blade.php) |
| Membuka detail | `GET` `/pegawai/vehicle-requests/{vehicle_request}` | [`VehicleRequestController::show()`](../../app/Http/Controllers/Pegawai/VehicleRequestController.php#L51) | kembali ke halaman sebelumnya atau daftar |

## Cara menguji

[`tests/Feature/VehicleFlowTest.php`](../../tests/Feature/VehicleFlowTest.php)
