# 06 BMD

Barang Milik Daerah dicatat seperti buku besar. Setiap kejadian ditulis sebagai transaksi, lalu laporan dihitung dari transaksi itu.

## Letak

| | |
|---|---|
| Menu | BMD: **Data BMD**, **Kartu Ruangan (KIR)**, **Laporan BMD** |
| Yang bisa membuka | Pengurus BMD, Super Admin |
| Route | [`routes/admin/barang-daerah.php`](../../routes/admin/barang-daerah.php) |
| Controller | [`app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php), [`app/Http/Controllers/Admin/BarangDaerah/BmdReportController.php`](../../app/Http/Controllers/Admin/BarangDaerah/BmdReportController.php) |
| Model | [`app/Models/BmdAsset.php`](../../app/Models/BmdAsset.php), [`app/Models/BmdTransaction.php`](../../app/Models/BmdTransaction.php) |
| Pengaturan | [`config/bmd.php`](../../config/bmd.php) |
| Tabel | `bmd_assets`, `bmd_transactions` |

## Istilah

| Istilah | Artinya |
|---|---|
| NIBAR | Nomor induk satu unit barang |
| KIBAR | Kartu riwayat satu barang |
| KIR | Daftar barang dalam satu ruangan |
| Golongan | Kelompok barang 1.3.1 (tanah) sampai 1.5.4 (aset lain-lain) |
| Intrakomptabel | Masuk neraca. Ekstrakomptabel dicatat tetapi di luar neraca |

## Alur

![Riwayat satu barang](../gambar/bmd-alur.png)

*Gambar: Riwayat satu barang.*

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Simpan** pada form baru | [`BmdAssetController::store()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L54) | Satu baris `bmd_assets` per unit, masing-masing dengan NIBAR dan transaksi perolehan |
| **Koreksi Data** | [`BmdAssetController::update()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L91) | Data barang, ditambah transaksi `correction` atau dua transaksi `reclassification` |
| **Simpan Transaksi** | [`BmdAssetController::storeTransaction()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L126) | Sesuai jenisnya, lihat di bawah |
| **Unduh Daftar BMD (CSV)** | [`BmdReportController::export()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdReportController.php#L60) | Tidak ada |

Transaksi perolehan tidak ditulis di controller. Modelnya membuatnya sendiri setiap kali barang baru disimpan:

Dari [`BmdAsset::booted()`](../../app/Models/BmdAsset.php#L91):

```php
/** Setiap BMD baru langsung punya baris perolehan di KIBAR. */
protected static function booted(): void
{
    static::created(fn (self $asset) => $asset->record('acquisition', [
        'transaction_date' => $asset->acquired_on ?? today(),
        'document_number' => $asset->acquisition_document,
        'description' => self::ACQUISITION_METHODS[$asset->acquisition_method] ?? null,
        'value_change' => $asset->acquisition_value ?? 0,
        'quantity_change' => 1,
    ]));
}
```

## Kode penting

### Akibat tiap transaksi

Dari [`BmdAssetController::effectOf()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L169):

```php
/**
 * Akibat transaksi pada data barang, pada saldo laporan, dan ringkasannya.
 *
 * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: ?string}
 */
private function effectOf(BmdAsset $asset, string $type, array $source, array $extra): array
{
    return match ($type) {
        'placement' => [$extra, [], collect([
            OrganizationalUnit::find($extra['organizational_unit_id'] ?? null)?->name,
            Room::find($extra['room_id'] ?? null)?->name,
            ($extra['holder_name'] ?? null) ? 'pemakai '.$extra['holder_name'] : null,
        ])->filter()->implode(', ') ?: 'Ditarik ke pengurus barang'],
        'condition' => [$extra, [], 'Kondisi '.BmdAsset::CONDITION_LABELS[$extra['condition']]],
        'capital' => [
            ['acquisition_value' => (float) $asset->acquisition_value + (float) $extra['cost']],
            ['cost' => $extra['cost'], 'value_change' => $extra['cost']], null,
        ],
        'maintenance' => [[], ['cost' => $extra['cost']], null],
        'inventory' => $extra['found']
            ? [['condition' => $extra['condition'], 'bmd_status' => 'active', 'last_inventoried_on' => $source['transaction_date']], [], 'Barang ada, kondisi '.BmdAsset::CONDITION_LABELS[$extra['condition']]]
            : [['bmd_status' => 'missing', 'last_inventoried_on' => $source['transaction_date']], [], 'Barang tidak ditemukan'],
        'deletion' => [
            ['bmd_status' => 'deleted'],
            ['value_change' => -(float) $asset->acquisition_value, 'quantity_change' => -1], BmdAsset::DELETION_REASONS[$extra['reason']],
        ],
        default => [[], [], null],
    };
}
```

Fungsi ini mengembalikan tiga hal: perubahan pada barang, angka untuk transaksinya, dan ringkasan. Perhatikan tiga contoh:

- `capital` (penambahan masa manfaat) menaikkan nilai barang.
- `maintenance` (pemeliharaan rutin) menyimpan biaya tetapi **tidak** menaikkan nilai.
- `deletion` mengurangi jumlah dan nilai, tetapi barisnya tetap ada. Kartu riwayatnya masih bisa dibuka.

### Nomor induk

Dari [`BmdAsset::nextNibar()`](../../app/Models/BmdAsset.php#L129):

```php
/** NIBAR: kode lokasi + tahun perolehan + kode barang 12 digit + nomor urut 6 digit. */
public static function nextNibar(string $itemCode, int $year): string
{
    $prefix = collect([config('bmd.location_code'), $year, str_replace('.', '', $itemCode)])->filter()->implode('.').'.';
    $last = self::where('bmd_code', 'like', $prefix.'%')->lockForUpdate()->max('bmd_code');

    return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 6, '0', STR_PAD_LEFT);
}
```

Susunannya: kode lokasi, tahun perolehan, kode barang, nomor urut 6 digit. Kode lokasi diambil dari `BMD_LOCATION_CODE` di `.env`. **Isi sebelum mencatat data resmi**, karena NIBAR yang sudah terbit tidak berubah.

### Laporan semester

Dari [`BmdReportController::index()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdReportController.php#L17):

```php
/** Rekap mutasi tambah dan kurang per golongan untuk satu semester. */
public function index(Request $request): View
{
    $year = min(max($request->integer('year', now()->year), 1901), now()->year);
    $semester = $request->integer('semester', now()->month <= 6 ? 1 : 2) === 1 ? 1 : 2;
    $start = Carbon::create($year, $semester === 1 ? 1 : 7, 1)->toDateString();
    $end = Carbon::create($year, $semester === 1 ? 6 : 12, 1)->endOfMonth()->toDateString();

    $totals = BmdTransaction::whereDate('transaction_date', '<=', $end)->selectRaw(
        'group_code,
        sum(case when transaction_date < ? then quantity_change else 0 end) as opening_count,
        sum(case when transaction_date < ? then value_change else 0 end) as opening_value,
        sum(case when transaction_date >= ? and quantity_change > 0 then quantity_change else 0 end) as added_count,
        sum(case when transaction_date >= ? and value_change > 0 then value_change else 0 end) as added_value,
        sum(case when transaction_date >= ? and quantity_change < 0 then -quantity_change else 0 end) as removed_count,
        sum(case when transaction_date >= ? and value_change < 0 then -value_change else 0 end) as removed_value',
        array_fill(0, 6, $start)
    )->groupBy('group_code')->get()->keyBy(fn ($row) => (string) $row->group_code);

    $rows = collect(BmdAsset::GROUPS)->when($totals->has(''), fn ($groups) => $groups->put('', 'Belum digolongkan'))
        ->map(fn ($label, $code) => ['code' => $code, 'label' => $label] + collect(['opening_count', 'opening_value', 'added_count', 'added_value', 'removed_count', 'removed_value'])
            ->mapWithKeys(fn ($column) => [$column => (float) ($totals->get($code)->{$column} ?? 0)])->all());

    return view('admin.barang-daerah.reports.index', [
        'rows' => $rows->values(), 'year' => $year, 'semester' => $semester, 'end' => Carbon::parse($end),
        'conditions' => BmdAsset::where('bmd_status', '!=', 'deleted')->selectRaw('`condition` as code, is_capitalized, count(*) as total, sum(acquisition_value) as value')
            ->groupBy('condition', 'is_capitalized')->get(),
    ]);
}
```

Saldo awal adalah jumlah semua perubahan sebelum semester dimulai. Tambah dan kurang adalah perubahan selama semester. Karena semuanya dihitung dari tanggal dokumen di `bmd_transactions`, laporan semester lama tetap bisa dibuka walau barangnya sekarang sudah dihapuskan.

Reklasifikasi menulis dua transaksi: keluar dari golongan lama dan masuk ke golongan baru. Dengan begitu saldo kedua golongan tetap cocok.

## Hubungan

| Ke | Lewat |
|---|---|
| Fasilitas | `room_id`, daftar ruangan yang sama dengan booking |
| Inventaris | `asset_id`, [`BmdAsset::asset()`](../../app/Models/BmdAsset.php#L102) |
| Unit organisasi | `organizational_unit_id`, [`BmdAsset::unit()`](../../app/Models/BmdAsset.php#L107) |

Kendaraan punya kolom `item_code` sendiri dan tidak terhubung otomatis ke BMD.

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Kode barang tidak sesuai golongan | [`BmdAssetController::validated()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L226) |
| Transaksi tanpa tanggal, nomor dokumen, atau keterangan | [`BmdAssetController::sourceRules()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L216) |
| Mengubah barang yang sudah dihapuskan | [`BmdAssetController::locked()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L253) |

Barang yang lebih dari 5 tahun belum diinventarisasi muncul di saringan "Perlu inventarisasi", lihat [`BmdAsset::scopeInventoryDue()`](../../app/Models/BmdAsset.php#L138).

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/barang-daerah/assets` | [`BmdAssetController::index()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L27) | [`admin.barang-daerah.assets.index`](../../resources/views/admin/barang-daerah/assets/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/barang-daerah/assets` | [`BmdAssetController::store()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L54) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/barang-daerah/assets/create` | [`BmdAssetController::create()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L48) | [`admin.barang-daerah.assets.form`](../../resources/views/admin/barang-daerah/assets/form.blade.php) |
| Membuka detail | `GET` `/admin/barang-daerah/assets/{asset}` | [`BmdAssetController::show()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L78) | [`admin.barang-daerah.assets.show`](../../resources/views/admin/barang-daerah/assets/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/barang-daerah/assets/{asset}` | [`BmdAssetController::update()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L91) | kembali ke halaman sebelumnya atau daftar |
| Mengunduh lampiran BMD | `GET` `/admin/barang-daerah/assets/{asset}/documents/{document}` | [`BmdAssetController::download()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L157) | unduhan berkas |
| Membuka form ubah | `GET` `/admin/barang-daerah/assets/{asset}/edit` | [`BmdAssetController::edit()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L85) | [`admin.barang-daerah.assets.form`](../../resources/views/admin/barang-daerah/assets/form.blade.php) |
| Mencatat transaksi BMD ke KIBAR | `POST` `/admin/barang-daerah/assets/{asset}/transactions` | [`BmdAssetController::storeTransaction()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdAssetController.php#L126) | kembali ke halaman sebelumnya atau daftar |
| Laporan mutasi per semester | `GET` `/admin/barang-daerah/reports` | [`BmdReportController::index()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdReportController.php#L17) | [`admin.barang-daerah.reports.index`](../../resources/views/admin/barang-daerah/reports/index.blade.php) |
| Mengunduh daftar BMD (CSV) | `GET` `/admin/barang-daerah/reports/export` | [`BmdReportController::export()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdReportController.php#L60) | unduhan berkas |
| Kartu Inventaris Ruangan (KIR) | `GET` `/admin/barang-daerah/room-cards` | [`BmdReportController::roomCard()`](../../app/Http/Controllers/Admin/BarangDaerah/BmdReportController.php#L47) | [`admin.barang-daerah.reports.room-card`](../../resources/views/admin/barang-daerah/reports/room-card.blade.php) |

## Cara menguji

[`tests/Feature/BmdFlowTest.php`](../../tests/Feature/BmdFlowTest.php)
