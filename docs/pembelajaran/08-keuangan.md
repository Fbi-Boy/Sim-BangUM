# 08 Keuangan

Mencatat uang yang keluar dan pertanggungjawabannya. Aplikasi tidak mengirim uang. Bendahara membayar lewat bank, lalu mencatat nomor buktinya di sini.

## Letak

| | |
|---|---|
| Menu bendahara | Keuangan: **Pembayaran Uang**, **Pembayaran Kendaraan** |
| Menu pemohon | Pengajuan Saya: **Pengajuan Uang** |
| Yang bisa membuka | Bendahara dan Super Admin. Pemohon lewat menu pengajuan |
| Route | [`routes/admin/keuangan.php`](../../routes/admin/keuangan.php), [`routes/pegawai.php`](../../routes/pegawai.php) |
| Controller | [`app/Http/Controllers/Admin/Keuangan/CashRequestController.php`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php), [`app/Http/Controllers/Admin/Keuangan/VehiclePaymentController.php`](../../app/Http/Controllers/Admin/Keuangan/VehiclePaymentController.php), [`app/Http/Controllers/Pegawai/CashRequestController.php`](../../app/Http/Controllers/Pegawai/CashRequestController.php) |
| Model | [`app/Models/CashRequest.php`](../../app/Models/CashRequest.php) |
| Tabel | `cash_requests`, dan `vehicle_expenses` untuk biaya kendaraan |

## Dari mana uang yang harus dibayar berasal

![Tiga sumber pembayaran](../gambar/keuangan-sumber.png)

*Gambar: Tiga sumber pembayaran.*

## Alur

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Kirim Pengajuan** | [`CashRequestController::store()`](../../app/Http/Controllers/Pegawai/CashRequestController.php#L30) | `cash_requests` baru, `submitted`, nomor UANG-TAHUN-0001 |
| **Setujui** | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) | `approved` |
| **Sudah Dibayar** | [`CashRequestController::pay()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L36) | Panjar jadi `paid`. Penggantian uang langsung `settled` |
| **Kirim LPJ** | [`CashRequestController::report()`](../../app/Http/Controllers/Pegawai/CashRequestController.php#L58) | `reported`, `used_amount`, nota terlampir |
| **Terima LPJ** | [`CashRequestController::settle()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L52) | `settled`, nomor bukti selisih bila ada |
| **Kembalikan** | [`CashRequestController::settle()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L52) | Kembali `paid` beserta alasannya |

![Panjar dan penggantian uang](../gambar/keuangan-status.png)

*Gambar: Panjar dan penggantian uang.*

Penggantian uang pribadi tidak perlu LPJ, karena notanya sudah dilampirkan saat mengajukan.

## Kode penting

### Satu pintu untuk semua tindakan bendahara

Dari [`CashRequestController::process()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L85):

```php
/** @param  callable(CashRequest): string  $action */
private function process(Request $request, CashRequest $cashRequest, string $status, callable $action): RedirectResponse
{
    return DB::transaction(function () use ($request, $cashRequest, $status, $action) {
        $cash = CashRequest::lockForUpdate()->findOrFail($cashRequest->id);
        if ($cash->status !== $status) {
            return back()->with('error', 'Pengajuan ini sudah diproses atau belum sampai tahap ini.');
        }
        if (in_array((int) $request->user()->id, [(int) $cash->requester_user_id, (int) $cash->approved_by], true)) {
            return back()->with('error', 'Pengaju dan penyetuju tidak boleh memproses pembayarannya sendiri.');
        }

        return back()->with('success', $action($cash));
    });
}
```

`pay` dan `settle` memanggil fungsi ini sambil menyebut status yang diharapkan. Di sinilah dua aturan ditegakkan sekaligus: tahapnya harus tepat, dan pengaju maupun penyetuju tidak boleh memproses.

### Membayar

Dari [`CashRequestController::pay()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L36):

```php
public function pay(Request $request, CashRequest $cashRequest): RedirectResponse
{
    $data = $request->validate(['paid_on' => 'required|date|before_or_equal:today|after_or_equal:'.($cashRequest->approved_at ?? today())->toDateString(), 'payment_reference' => 'required|string|max:100']);

    return $this->process($request, $cashRequest, 'approved', function (CashRequest $cash) use ($request, $data) {
        $done = $cash->kind === 'reimburse';
        $cash->update($data + ['paid_by_user_id' => $request->user()->id] + ($done
            ? ['status' => 'settled', 'used_amount' => $cash->amount, 'settled_on' => $data['paid_on'], 'settled_by_user_id' => $request->user()->id]
            : ['status' => 'paid']));
        ActivityLogger::log('cash.request.paid', $cash, $cash->request_number.' dibayar dengan bukti '.$data['payment_reference']);

        return 'Pembayaran dicatat.';
    });
}
```

Tanggal bayar tidak boleh di masa depan dan tidak boleh sebelum tanggal disetujui.

### Selisih

`CashRequest::difference()` membandingkan jumlah yang dibayar dengan yang terpakai:

Dari [`CashRequest::difference()`](../../app/Models/CashRequest.php#L59):

```php
/** Positif berarti sisa yang disetor, negatif berarti kekurangan yang dibayar bendahara. */
public function difference(): float
{
    return $this->used_amount === null ? 0.0 : round($this->amount - $this->used_amount, 2);
}
```

Kalau hasilnya bukan nol, **Terima LPJ** memerlukan nomor bukti setor sisa atau bukti kurang bayar.

### Menyamakan dengan perjalanan dinas

Dari [`CashRequestController::syncTravel()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L77):

```php
/** Perjalanan dinas ikut selesai, atau kembali menunggu LPJ, sesuai hasil pemeriksaan. */
private function syncTravel(CashRequest $cash, string $status): void
{
    if ($cash->travel?->status === 'reported') {
        $cash->travel->update(['status' => $status]);
    }
}
```

Uang perjalanan dinas menunjuk ke perjalanannya lewat `official_travel_request_id`. LPJ diterima berarti perjalanannya `completed`. LPJ dikembalikan berarti perjalanannya kembali `approved`, dan pemohon mengisi LPJ lagi dari menu Perjalanan Dinas, bukan dari Pengajuan Uang.

## Hubungan

| Ke | Lewat |
|---|---|
| Perjalanan dinas | [`OfficialTravelRequest::createCash()`](../../app/Models/OfficialTravelRequest.php#L216) membuat pengajuannya, [`CashRequest::travel()`](../../app/Models/CashRequest.php#L48) menunjuk balik |
| Kendaraan | Membaca `vehicle_expenses` langsung, tidak lewat `cash_requests` |
| Sidebar | Panjar berstatus `paid` terus dihitung sebagai tugas pemohon ([`TaskCounts::queries()`](../../app/Support/TaskCounts.php#L45)) |

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Mengajukan tanpa lampiran | [`CashRequestController::store()`](../../app/Http/Controllers/Pegawai/CashRequestController.php#L30) |
| Pengaju atau penyetuju membayar sendiri | [`CashRequestController::process()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L85) |
| Pencatat, pemeriksa, atau penyetuju biaya kendaraan membayar sendiri | [`VehiclePaymentController::pay()`](../../app/Http/Controllers/Admin/Keuangan/VehiclePaymentController.php#L37) |
| LPJ tanpa nota padahal ada uang terpakai | [`CashRequestController::report()`](../../app/Http/Controllers/Pegawai/CashRequestController.php#L58) |
| LPJ uang perjalanan dinas dikirim dari menu Pengajuan Uang | [`CashRequestController::report()`](../../app/Http/Controllers/Pegawai/CashRequestController.php#L58) |

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/keuangan/cash-requests` | [`CashRequestController::index()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L18) | [`admin.keuangan.cash-requests.index`](../../resources/views/admin/keuangan/cash-requests/index.blade.php) |
| Mencatat pembayaran uang | `POST` `/admin/keuangan/cash-requests/{cashRequest}/pay` | [`CashRequestController::pay()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L36) | kembali ke halaman sebelumnya atau daftar |
| Menerima atau mengembalikan LPJ | `POST` `/admin/keuangan/cash-requests/{cashRequest}/settle` | [`CashRequestController::settle()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L52) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/admin/keuangan/vehicle-payments` | [`VehiclePaymentController::index()`](../../app/Http/Controllers/Admin/Keuangan/VehiclePaymentController.php#L17) | [`admin.keuangan.vehicle-payments.index`](../../resources/views/admin/keuangan/vehicle-payments/index.blade.php) |
| Mencatat pembayaran biaya kendaraan | `POST` `/admin/keuangan/vehicle-payments/{expense}/pay` | [`VehiclePaymentController::pay()`](../../app/Http/Controllers/Admin/Keuangan/VehiclePaymentController.php#L37) | kembali ke halaman sebelumnya atau daftar |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/pegawai/cash-requests` | [`CashRequestController::index()`](../../app/Http/Controllers/Pegawai/CashRequestController.php#L17) | [`pegawai.cash-requests.index`](../../resources/views/pegawai/cash-requests/index.blade.php) |
| Menyimpan data baru | `POST` `/pegawai/cash-requests` | [`CashRequestController::store()`](../../app/Http/Controllers/Pegawai/CashRequestController.php#L30) | kembali ke halaman sebelumnya atau daftar |
| Mengirim LPJ uang panjar | `POST` `/pegawai/cash-requests/{cashRequest}/report` | [`CashRequestController::report()`](../../app/Http/Controllers/Pegawai/CashRequestController.php#L58) | kembali ke halaman sebelumnya atau daftar |

## Cara menguji

[`tests/Feature/CashRequestFlowTest.php`](../../tests/Feature/CashRequestFlowTest.php)
