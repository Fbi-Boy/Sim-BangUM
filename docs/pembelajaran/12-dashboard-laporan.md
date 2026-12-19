# 12 Dashboard dan laporan

Halaman yang hanya membaca data. Tidak ada tabel khusus, semua angkanya dihitung dari tabel modul lain.

## Letak

| | |
|---|---|
| Menu | **Dashboard** untuk semua. Laporan: **Laporan Pemeriksaan** untuk Auditor |
| Route | [`routes/shared.php`](../../routes/shared.php), [`routes/auditor.php`](../../routes/auditor.php) |
| Controller | [`app/Http/Controllers/Shared/DashboardController.php`](../../app/Http/Controllers/Shared/DashboardController.php), [`app/Http/Controllers/Auditor/ReportViewerController.php`](../../app/Http/Controllers/Auditor/ReportViewerController.php), [`app/Http/Controllers/Shared/ReportController.php`](../../app/Http/Controllers/Shared/ReportController.php) |
| Aturan | [`app/Support/RoleDashboard.php`](../../app/Support/RoleDashboard.php), [`app/Support/TaskCounts.php`](../../app/Support/TaskCounts.php), [`app/Support/DispositionSummary.php`](../../app/Support/DispositionSummary.php), [`app/Support/GlobalSearch.php`](../../app/Support/GlobalSearch.php) |
| Tampilan | [`dashboard.main`](../../resources/views/dashboard/main.blade.php) |

## Alur dashboard

![Satu tampilan, lima belas isi](../gambar/dashboard-alur.png)

*Gambar: Satu tampilan, lima belas isi.*

Dari [`DashboardController::index()`](../../app/Http/Controllers/Shared/DashboardController.php#L12):

```php
public function index()
{
    $user = Auth::user();

    if (! $user) {
        return redirect()->route('login');
    }

    $roles = $user->activeRoleCodes();
    foreach (array_keys(RoleDashboard::ROLES) as $role) {
        if ($roles->contains($role)) {
            return view('dashboard.main', [
                'dash' => RoleDashboard::for($user, $role),
                'dispositionNotifs' => DispositionSummary::notifications(DispositionSummary::pending($user)),
            ]);
        }
    }

    abort(403, 'Role Anda belum memiliki dashboard.');
}
```

Orang dengan beberapa role melihat dashboard dari role yang lebih dulu di [`RoleDashboard::ROLES`](../../app/Support/RoleDashboard.php#L42). Isinya dipilih di sini:

Dari [`RoleDashboard::data()`](../../app/Support/RoleDashboard.php#L221):

```php
/** @return array<string, mixed> */
private function data(): array
{
    $counts = collect(TaskCounts::for($this->user));
    $content = match ($this->role) {
        'super_admin' => $this->superAdmin(),
        'kepala_bagian', 'kasubbag' => $this->official($counts),
        'pengemudi' => $this->driver($counts),
        'auditor' => $this->auditor(),
        'admin_inventaris' => $this->inventory($counts),
        'petugas_arsip' => $this->archive($counts),
        'pengurus_bmd' => $this->regionalAssets($counts),
        'admin_kendaraan' => $this->vehicles($counts),
        'bendahara' => $this->treasurer(),
        'admin_fasilitas' => $this->facilities($counts),
        'admin_protokol' => $this->protocol($counts),
        'admin_perjalanan_dinas' => $this->travel($counts),
        'admin_persuratan' => $this->correspondence(),
        default => $this->employee($counts),
    };

    return $content + [
        'role' => self::ROLES[$this->role],
        'art' => $this->role,
        'banner' => $this->banner($counts),
        'menus' => $this->menus(),
        'schedule' => $this->schedule(),
        'notifications' => $this->notifications($counts),
        'contacts' => $this->contacts(),
        'people' => $this->people(),
    ];
}
```

Semua role memakai satu berkas tampilan. Yang berbeda hanya datanya, jadi memperbaiki tampilan cukup sekali.

| Mau mengubah | Ubah di |
|---|---|
| Kartu dan grafik satu role | Fungsi role itu di [`app/Support/RoleDashboard.php`](../../app/Support/RoleDashboard.php), misalnya [`RoleDashboard::treasurer()`](../../app/Support/RoleDashboard.php#L473) |
| Akses cepat | [`RoleDashboard::ROLE_MENUS`](../../app/Support/RoleDashboard.php#L141) dan [`RoleDashboard::MENUS`](../../app/Support/RoleDashboard.php#L86) |
| Tulisan notifikasi | [`RoleDashboard::TASKS`](../../app/Support/RoleDashboard.php#L164) |
| Animasi banner | `public/images/dashboard/<kode role>.webp` dan `<kode role>-diam.webp` |

## Angka di sidebar

[`TaskCounts::queries()`](../../app/Support/TaskCounts.php#L45) berisi daftar "nama menu" ke "data yang menunggu". Daftar yang sama dipakai dua kali: dihitung jumlahnya untuk sidebar, dan diambil isinya untuk notifikasi dashboard. Karena sumbernya satu, kedua angka selalu cocok.

Menambah angka pada menu baru:

1. Tambahkan satu baris di [`TaskCounts::queries()`](../../app/Support/TaskCounts.php#L45).
2. Tambahkan judul notifikasinya di [`RoleDashboard::TASKS`](../../app/Support/RoleDashboard.php#L164).

## Pencarian di bar atas

[`GlobalSearch::sources()`](../../app/Support/GlobalSearch.php#L55) menyusun daftar data yang boleh dicari menurut role. Pegawai hanya mencari miliknya sendiri, admin mencari modulnya. Hasilnya maksimal 4 per kelompok.

## Riwayat di halaman detail

[`RecordHistory::for()`](../../app/Support/RecordHistory.php#L37) menyusun perjalanan satu data dari kolom waktunya dan dari `approval_logs`. Tidak ada tabel riwayat tersendiri, kecuali untuk progres disposisi dan kartu BMD.

## Laporan auditor

| Laporan | Fungsi | Sumber |
|---|---|---|
| Persuratan | [`ReportViewerController::correspondence()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L26) | `incoming_letters`, `outgoing_letters` |
| Peminjaman aset | [`ReportViewerController::loans()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L41) | `asset_loans` |
| ATK | [`ReportViewerController::stock()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L49) | `stock_requests` |
| Kendaraan | [`ReportViewerController::vehicles()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L57) | `vehicle_requests` |
| Ruangan | [`ReportViewerController::bookings()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L65) | `room_bookings` |
| Perjalanan dinas | [`ReportViewerController::travel()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L73) | `official_travel_requests` |

**Unduh CSV** memakai [`ReportViewerController::exportCsv()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L98). Berkas dikirim baris demi baris, dan tiga huruf di awalnya (`\xEF\xBB\xBF`) membuat Excel membaca huruf dengan benar.

Auditor tidak punya route untuk mengubah data modul. Perlindungannya bukan sekadar tombol yang disembunyikan.

## Laporan lain

| Laporan | Letak |
|---|---|
| Laporan kendaraan per semester | [`VehicleExpenseController::report()`](../../app/Http/Controllers/Admin/Kendaraan/VehicleExpenseController.php#L101) |
| Laporan BMD per semester | [`BmdReportController::index()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdReportController.php#L17) |
| Laporan insiden keamanan | [`SecurityController::report()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L59) |
| Rekap semua modul di `/reports` | [`ReportController::index()`](../../app/Http/Controllers/Shared/ReportController.php#L20). Dibuka dari akses cepat dashboard, tidak ada di sidebar |

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Mengunduh laporan sebagai CSV | `GET` `/auditor/export/{type}` | [`ReportViewerController::exportCsv()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L98) | unduhan berkas |
| Menampilkan daftar | `GET` `/auditor/reports` | [`ReportViewerController::index()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L21) | [`auditor.reports.index`](../../resources/views/auditor/reports/index.blade.php) |
| Laporan booking ruangan | `GET` `/auditor/reports/bookings` | [`ReportViewerController::bookings()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L65) | [`auditor.reports.bookings`](../../resources/views/auditor/reports/bookings.blade.php) |
| Laporan surat masuk dan keluar | `GET` `/auditor/reports/correspondence` | [`ReportViewerController::correspondence()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L26) | [`auditor.reports.correspondence`](../../resources/views/auditor/reports/correspondence.blade.php) |
| Laporan peminjaman aset | `GET` `/auditor/reports/loans` | [`ReportViewerController::loans()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L41) | [`auditor.reports.loans`](../../resources/views/auditor/reports/loans.blade.php) |
| Laporan permintaan ATK | `GET` `/auditor/reports/stock` | [`ReportViewerController::stock()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L49) | [`auditor.reports.stock`](../../resources/views/auditor/reports/stock.blade.php) |
| Laporan perjalanan dinas | `GET` `/auditor/reports/travel` | [`ReportViewerController::travel()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L73) | [`auditor.reports.travel`](../../resources/views/auditor/reports/travel.blade.php) |
| Laporan permohonan kendaraan | `GET` `/auditor/reports/vehicles` | [`ReportViewerController::vehicles()`](../../app/Http/Controllers/Auditor/ReportViewerController.php#L57) | [`auditor.reports.vehicles`](../../resources/views/auditor/reports/vehicles.blade.php) |
| Dashboard sesuai role | `GET` `/dashboard` | [`DashboardController::index()`](../../app/Http/Controllers/Shared/DashboardController.php#L12) | [`dashboard.main`](../../resources/views/dashboard/main.blade.php) |
| Menampilkan daftar | `GET` `/reports` | [`ReportController::index()`](../../app/Http/Controllers/Shared/ReportController.php#L20) | [`shared.reports.index`](../../resources/views/shared/reports/index.blade.php) |
| Pencarian data di bar atas | `GET` `/search` | [`SearchController::__invoke()`](../../app/Http/Controllers/Shared/SearchController.php#L13) | kembali ke halaman sebelumnya atau daftar |

## Cara menguji

[`tests/Feature/RoleDashboardTest.php`](../../tests/Feature/RoleDashboardTest.php), [`tests/Feature/TableListingTest.php`](../../tests/Feature/TableListingTest.php), dan [`tests/Feature/RecordHistoryTest.php`](../../tests/Feature/RecordHistoryTest.php).
