# 11 Perjalanan dinas

Pengajuan, hitungan biaya per orang, surat tugas, uang, dan LPJ. Domain ini paling banyak mengikuti peraturan, terutama Perbup Probolinggo 61/2023.

## Letak

| | |
|---|---|
| Menu admin | Perjalanan Dinas: **Permohonan** |
| Menu pemohon | Pengajuan Saya: **Perjalanan Dinas** |
| Yang bisa membuka | Admin Perjalanan Dinas dan Super Admin. Pemohon dan peserta melihat perjalanannya sendiri |
| Route | [`routes/admin/perjalanan-dinas.php`](../../routes/admin/perjalanan-dinas.php), [`routes/pegawai.php`](../../routes/pegawai.php) |
| Controller | [`app/Http/Controllers/Admin/PerjalananDinas/TravelRequestController.php`](../../app/Http/Controllers/Admin/PerjalananDinas/TravelRequestController.php), [`app/Http/Controllers/Pegawai/TravelRequestController.php`](../../app/Http/Controllers/Pegawai/TravelRequestController.php) |
| Model | [`app/Models/OfficialTravelRequest.php`](../../app/Models/OfficialTravelRequest.php), [`app/Models/OfficialTravelParticipant.php`](../../app/Models/OfficialTravelParticipant.php) |
| Aturan | [`app/Support/TravelCost.php`](../../app/Support/TravelCost.php), tarif di [`config/travel.php`](../../config/travel.php) |
| Tabel | `official_travel_requests`, `official_travel_participants`, `cash_requests` |

## Alur

![Perjalanan dinas dan uangnya](../gambar/dinas-urutan.png)

*Gambar: Perjalanan dinas dan uangnya.*

![Status perjalanan dinas](../gambar/dinas-status.png)

*Gambar: Status perjalanan dinas.*

Pemohon bisa membatalkan sebelum berangkat, dari status mana pun sampai `approved`.

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Ajukan** | [`TravelRequestController::store()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L38) | Perjalanan `submitted`, pemohon jadi ketua rombongan |
| Simpan rincian dan teruskan | [`TravelRequestController::verify()`](../../app/Http/Controllers/Admin/PerjalananDinas/TravelRequestController.php#L46) | Biaya tiap peserta terisi, `verified` |
| **Kembalikan ke Pemohon** | [`TravelRequestController::return()`](../../app/Http/Controllers/Admin/PerjalananDinas/TravelRequestController.php#L79) | `rejected` dengan alasan |
| **Setujui** | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) lalu [`OfficialTravelRequest::issueAssignment()`](../../app/Models/OfficialTravelRequest.php#L184) | Nomor surat tugas, `cash_requests` baru |
| **Cetak Surat Tugas** | [`TravelRequestController::print()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L155) | Tidak ada |
| **Kirim LPJ** | [`TravelRequestController::report()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L87) | Biaya terpakai, `reported` atau langsung `completed` |
| **Batalkan** | [`TravelRequestController::cancel()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L126) | `cancelled`, uang muka harus dikembalikan bila sudah dibayar |

## Kode penting

### Tarif

Dari [`TravelCost::rates()`](../../app/Support/TravelCost.php#L21):

```php
/**
 * Tarif satuan untuk satu tingkat jabatan pada perjalanan ini.
 *
 * @return array{daily: float, lodging: float, representation: float, local_transport: float}
 */
public static function rates(OfficialTravelRequest $travel, string $tier): array
{
    [, $homeDaily, $hotelColumn, $outside, $inside, $getsLocalTransport] = config("travel.tiers.{$tier}");
    [$daily, $training, $hotels] = config('travel.provinces')[$travel->province];
    $isLocal = $travel->scope === 'local';
    $isShort = $travel->isShort();

    return [
        'daily' => (float) match (true) {
            $isShort => 0,
            $travel->purpose_type === 'training' => $training,
            $isLocal => 0,
            $travel->province === config('travel.home_province') => $homeDaily,
            default => $daily,
        },
        'lodging' => (float) ($isLocal ? 0 : $hotels[$hotelColumn]),
        'representation' => (float) ($isShort || $travel->purpose_type === 'training' ? 0 : ($isLocal ? $inside : $outside)),
        'local_transport' => (float) ($isLocal && $getsLocalTransport && $travel->transport_mode !== 'dinas' ? config('travel.local_transport') : 0),
    ];
}
```

| Keadaan | Uang harian | Penginapan |
|---|---|---|
| Sampai 8 jam | Tidak ada | Sesuai malam, jadi nol |
| Pelatihan | Tarif diklat provinsi tujuan | Batas hotel provinsi tujuan |
| Dalam kabupaten | Tidak ada, diganti transport lokal untuk tingkat tertentu | Tidak ada |
| Dalam provinsi sendiri | Tarif menurut tingkat jabatan | Batas hotel provinsi |
| Luar provinsi | Tarif provinsi tujuan | Batas hotel provinsi tujuan |

Tingkat biaya dan tarif provinsi ada di [`config/travel.php`](../../config/travel.php). Kalau peraturannya berubah, cukup ubah berkas itu.

### Rencana dan kenyataan

Tiap peserta punya dua kelompok kolom: `*_amount` untuk rencana dan `*_used` untuk yang terpakai.

Dari [`TravelCost::actual()`](../../app/Support/TravelCost.php#L65):

```php
/**
 * Biaya yang benar-benar dipakai. Uang harian dan representasi lumpsum mengikuti jumlah hari, transport dan hotel sesuai bukti.
 *
 * @return array{daily_used: float, transport_used: float, lodging_used: float, representation_used: float}
 */
public static function actual(OfficialTravelRequest $travel, OfficialTravelParticipant $person, CarbonInterface $returnedAt, float $transport, float $lodging): array
{
    if (! $person->tier) {
        return ['daily_used' => 0, 'transport_used' => $transport, 'lodging_used' => 0, 'representation_used' => 0];
    }
    $actual = $travel->replicate()->forceFill(['return_at' => $returnedAt]);
    $plan = self::plan($actual, $person->tier, $person->lodging_mode, $transport);

    return [
        'daily_used' => $plan['daily_amount'],
        'transport_used' => $plan['transport_amount'],
        'lodging_used' => $person->lodging_mode === 'hotel' ? $lodging : $plan['lodging_amount'],
        'representation_used' => $plan['representation_amount'],
    ];
}
```

Uang harian dibayar tetap menurut jumlah hari, jadi dihitung ulang dari waktu kembali yang sebenarnya. Pulang lebih cepat berarti uang harian berkurang. Transport dan hotel mengikuti bukti, dan hotel tidak boleh melebihi batas tarif.

### Surat tugas dan uang

Dari [`OfficialTravelRequest::issueAssignment()`](../../app/Models/OfficialTravelRequest.php#L184):

```php
/** Persetujuan Kepala Bagian sekaligus menerbitkan surat tugas dan meneruskan uangnya ke bendahara. */
public function issueAssignment(User $official): void
{
    $number = self::whereYear('approved_at', now()->year)->whereNotNull('assignment_number')->lockForUpdate()->count() + 1;
    $this->update(['assignment_number' => sprintf('090/%03d/%s/%d', $number, config('travel.office_code'), now()->year), 'rejection_reason' => null]);

    if ($this->total() > 0) {
        $this->createCash($official, $this->total(), 'approved');
    }
}
```

Persetujuan Kepala Bagian melakukan dua hal sekaligus: memberi nomor surat tugas, dan membuat pengajuan uang yang sudah berstatus `approved`. Karena itu uang perjalanan tidak perlu disetujui dua kali.

### Menyelesaikan uangnya

Dari [`OfficialTravelRequest::sendSettlement()`](../../app/Models/OfficialTravelRequest.php#L198):

```php
/**
 * Kirim biaya yang terpakai ke bendahara. Tanpa uang muka, seluruh biaya menjadi kurang bayar.
 * Mengembalikan true bila bendahara masih harus memeriksa.
 */
public function sendSettlement(float $used, string $notes): bool
{
    $cash = CashRequest::where('official_travel_request_id', $this->id)->lockForUpdate()->first();
    if (! $cash && $used <= 0) {
        return false;
    }
    $cash ??= $this->createCash($this->approver, 0, 'approved');
    if (! $cash->paid_on && $used <= 0) {
        $cash->update(['status' => 'cancelled', 'rejection_reason' => $notes]);

        return false;
    }
    $cash->update(['status' => 'reported', 'used_amount' => $used, 'report_notes' => mb_substr($notes, 0, 300), 'reported_at' => now(), 'rejection_reason' => null]
        + ($cash->paid_on ? [] : ['amount' => 0]));

    return true;
}
```

Cara membacanya:

1. Tidak ada uang dan tidak ada biaya: selesai, bendahara tidak perlu memeriksa.
2. Uang belum sempat dibayar dan tidak ada biaya: pengajuannya dibatalkan.
3. Selain itu, LPJ dikirim ke bendahara. Kalau uang muka belum pernah dibayar, `amount` menjadi 0 sehingga seluruh biaya terhitung kurang bayar.

Fungsi yang sama dipakai saat LPJ dan saat pembatalan.

## Hubungan

| Ke | Lewat |
|---|---|
| Keuangan | [`OfficialTravelRequest::cash()`](../../app/Models/OfficialTravelRequest.php#L64). Keputusan bendahara kembali lewat [`CashRequestController::syncTravel()`](../../app/Http/Controllers/Admin/Keuangan/CashRequestController.php#L77) |
| Persetujuan | Jenis `travel-request`, hanya Kepala Bagian. Peserta tidak boleh menyetujui |
| Akun | Peserta bisa berupa akun atau tamu luar yang hanya dicatat namanya |

Memilih angkutan "Kendaraan dinas" **tidak** otomatis membuat permohonan kendaraan. Itu diajukan terpisah di menu Kendaraan.

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Waktu berangkat sudah lewat | [`TravelRequestController::validated()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L197) dan [`OfficialTravelRequest::isTooLate()`](../../app/Models/OfficialTravelRequest.php#L124) |
| Peserta punya perjalanan lain pada jadwal itu | [`TravelRequestController::validated()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L197) |
| LPJ sebelum perjalanan selesai | [`OfficialTravelRequest::needsReport()`](../../app/Models/OfficialTravelRequest.php#L106) |
| Hotel melebihi batas | [`TravelRequestController::report()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L87) |
| Waktu kembali melewati surat tugas | [`TravelRequestController::report()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L87) |

Batas LPJ 5 hari kerja dihitung di [`OfficialTravelRequest::reportDeadline()`](../../app/Models/OfficialTravelRequest.php#L130). Hari libur nasional belum ikut dihitung. Batas ini berupa peringatan, LPJ yang terlambat tetap bisa dikirim.

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/perjalanan-dinas/requests` | [`TravelRequestController::index()`](../../app/Http/Controllers/Admin/PerjalananDinas/TravelRequestController.php#L18) | [`admin.perjalanan-dinas.requests.index`](../../resources/views/admin/perjalanan-dinas/requests/index.blade.php) |
| Membuka detail | `GET` `/admin/perjalanan-dinas/requests/{travelRequest}` | [`TravelRequestController::show()`](../../app/Http/Controllers/Admin/PerjalananDinas/TravelRequestController.php#L32) | [`admin.perjalanan-dinas.requests.show`](../../resources/views/admin/perjalanan-dinas/requests/show.blade.php) |
| Mengembalikan pengajuan ke pemohon | `POST` `/admin/perjalanan-dinas/requests/{travelRequest}/return` | [`TravelRequestController::return()`](../../app/Http/Controllers/Admin/PerjalananDinas/TravelRequestController.php#L79) | kembali ke halaman sebelumnya atau daftar |
| Mengisi rincian biaya dan meneruskan ke Kabag | `POST` `/admin/perjalanan-dinas/requests/{travelRequest}/verify` | [`TravelRequestController::verify()`](../../app/Http/Controllers/Admin/PerjalananDinas/TravelRequestController.php#L46) | kembali ke halaman sebelumnya atau daftar |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/pegawai/travel-requests` | [`TravelRequestController::index()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L22) | [`pegawai.travel-requests.index`](../../resources/views/pegawai/travel-requests/index.blade.php) |
| Menyimpan data baru | `POST` `/pegawai/travel-requests` | [`TravelRequestController::store()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L38) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/pegawai/travel-requests/create` | [`TravelRequestController::create()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L33) | [`pegawai.travel-requests.form`](../../resources/views/pegawai/travel-requests/form.blade.php) |
| Pemohon membatalkan perjalanan | `POST` `/pegawai/travel-requests/{travelRequest}/cancel` | [`TravelRequestController::cancel()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L126) | kembali ke halaman sebelumnya atau daftar |
| Mengirim LPJ perjalanan | `POST` `/pegawai/travel-requests/{travelRequest}/report` | [`TravelRequestController::report()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L87) | kembali ke halaman sebelumnya atau daftar |
| Membuka detail | `GET` `/pegawai/travel-requests/{travel_request}` | [`TravelRequestController::show()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L52) | [`pegawai.travel-requests.show`](../../resources/views/pegawai/travel-requests/show.blade.php) |
| Menyimpan perubahan | `PUT` `/pegawai/travel-requests/{travel_request}` | [`TravelRequestController::update()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L66) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/pegawai/travel-requests/{travel_request}/edit` | [`TravelRequestController::edit()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L59) | [`pegawai.travel-requests.form`](../../resources/views/pegawai/travel-requests/form.blade.php) |
| Mencetak surat tugas, SPD, dan kuitansi | `GET` `/travel-requests/{travelRequest}/print` | [`TravelRequestController::print()`](../../app/Http/Controllers/Pegawai/TravelRequestController.php#L155) | [`pegawai.travel-requests.print`](../../resources/views/pegawai/travel-requests/print.blade.php) |

## Cara menguji

[`tests/Feature/TravelFlowTest.php`](../../tests/Feature/TravelFlowTest.php)
