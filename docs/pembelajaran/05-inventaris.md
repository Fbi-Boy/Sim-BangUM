# 05 Inventaris

Dua hal berbeda dalam satu modul. **Aset** dipinjam lalu kembali. **ATK** dipakai habis, jadi yang dijaga adalah jumlahnya.

## Letak

| | |
|---|---|
| Menu admin | Inventaris: **Aset**, **Peminjaman**, **Item ATK**, **Permintaan ATK**, **Kategori** |
| Menu pemohon | Pengajuan Saya: **Pinjam Aset**, **Minta ATK** |
| Yang bisa membuka | Admin Inventaris dan Super Admin. Pemohon lewat menu pengajuan |
| Route | [`routes/admin/inventaris.php`](../../routes/admin/inventaris.php), [`routes/pegawai.php`](../../routes/pegawai.php) |
| Controller admin | [`app/Http/Controllers/Admin/Inventaris/AssetController.php`](../../app/Http/Controllers/Admin/Inventaris/AssetController.php), [`app/Http/Controllers/Admin/Inventaris/AssetLoanController.php`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php), [`app/Http/Controllers/Admin/Inventaris/SupplyItemController.php`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php), [`app/Http/Controllers/Admin/Inventaris/StockRequestController.php`](../../app/Http/Controllers/Admin/Inventaris/StockRequestController.php) |
| Controller pemohon | [`app/Http/Controllers/Pegawai/AssetLoanRequestController.php`](../../app/Http/Controllers/Pegawai/AssetLoanRequestController.php), [`app/Http/Controllers/Pegawai/StockRequestController.php`](../../app/Http/Controllers/Pegawai/StockRequestController.php) |
| Aturan | [`app/Support/StockLedger.php`](../../app/Support/StockLedger.php) |
| Tabel | `assets`, `asset_loans`, `supply_items`, `stock_requests`, `stock_request_items`, `stock_transactions` |

## Alur peminjaman aset

![Status peminjaman dan status asetnya](../gambar/inventaris-pinjam.png)

*Gambar: Status peminjaman dan status asetnya.*

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Ajukan Peminjaman** | [`AssetLoanRequestController::store()`](../../app/Http/Controllers/Pegawai/AssetLoanRequestController.php#L32) | `asset_loans` baru, `submitted` |
| **Setujui** | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) | `approved`. Asetnya belum berubah |
| **Serahkan** | [`AssetLoanController::issue()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L42) | Pinjaman `issued`, aset `loaned` |
| **Catat Pengembalian** | [`AssetLoanController::return()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L73) | Pinjaman `returned`, kondisi dan status aset diperbarui |

Status aset baru berubah saat **diserahkan**, bukan saat disetujui. Sampai barangnya benar-benar berpindah tangan, aset itu masih ada di kantor.

## Alur permintaan ATK

![Permintaan ATK dan pengaruhnya ke stok](../gambar/inventaris-atk.png)

*Gambar: Permintaan ATK dan pengaruhnya ke stok.*

| Tombol | Fungsi | Yang berubah |
|---|---|---|
| **Kirim Permintaan** | [`StockRequestController::store()`](../../app/Http/Controllers/Pegawai/StockRequestController.php#L36) | `stock_requests` dan rinciannya |
| **Setujui** | [`RequestApproval::decide()`](../../app/Support/RequestApproval.php#L82) | `approved_quantity` diisi. Stok belum berkurang |
| **Keluarkan Stok** | [`StockRequestController::issue()`](../../app/Http/Controllers/Admin/Inventaris/StockRequestController.php#L34) | Stok berkurang, kartu stok bertambah, `issued_quantity` diisi |
| **Simpan Stok** | [`SupplyItemController::updateStock()`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php#L77) | Barang masuk atau penyesuaian |

Barang yang sama ditulis dua kali dalam satu permintaan akan dijumlahkan menjadi satu baris.

## Kode penting: kartu stok

Semua perubahan stok lewat satu pintu, [`app/Support/StockLedger.php`](../../app/Support/StockLedger.php).

Dari [`StockLedger::record()`](../../app/Support/StockLedger.php#L31):

```php
private static function record(SupplyItem $item, string $type, float $quantity, User $user, ?string $note, ?StockRequest $request = null): void
{
    $balance = round((float) $item->current_stock + $quantity, 3);
    if ($balance < 0) {
        throw new \RuntimeException('Stok kurang: '.$item->name);
    }
    $item->update(['current_stock' => $balance]);
    $item->transactions()->create([
        'stock_request_id' => $request?->id, 'type' => $type, 'quantity' => $quantity,
        'balance_after' => $balance, 'note' => $note, 'user_id' => $user->id,
    ]);
}
```

- Stok baru dihitung dari stok sekarang ditambah perubahan. Keluar berarti angka negatif.
- Kalau hasilnya minus, prosesnya dihentikan dengan `RuntimeException`. Karena berada di dalam transaksi, barang lain dalam permintaan yang sama ikut batal. Tidak ada permintaan yang keluar setengah.
- `current_stock` dan baris `stock_transactions` ditulis bersamaan, jadi jumlah dan riwayatnya selalu cocok.

Jenis perubahannya: `opening` stok awal, `in` barang masuk, `out` dikeluarkan, `adjustment` penyesuaian dari hitung fisik ([`StockLedger::adjustTo()`](../../app/Support/StockLedger.php#L23)).

**Jangan** mengubah `current_stock` langsung dari kode lain. Kartu stoknya tidak akan cocok lagi.

## Hubungan

| Ke | Lewat |
|---|---|
| Persetujuan | Jenis `asset-loan` dan `stock-request`, lihat [03](03-persetujuan.md) |
| BMD | Satu aset bisa ditautkan ke satu BMD, [`Asset::bmd()`](../../app/Models/Asset.php#L30) |
| Sidebar | Angka di menu: siap diserahkan, terlambat, siap dikeluarkan, stok rendah dan habis ([`TaskCounts::queries()`](../../app/Support/TaskCounts.php#L45)) |

## Kapan ditolak

| Kejadian | Letak |
|---|---|
| Meminjam aset yang tidak tersedia | [`AssetLoanRequestController::store()`](../../app/Http/Controllers/Pegawai/AssetLoanRequestController.php#L32) |
| Jadwal pinjam bentrok dengan pinjaman lain | [`RequestApproval::problem()`](../../app/Support/RequestApproval.php#L136) |
| Menyerahkan aset yang masih dipinjam orang lain | [`AssetLoanController::issue()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L42) |
| Mencatat rusak tanpa keterangan | [`AssetLoanController::return()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L73) |
| Stok tidak cukup | [`RequestApproval::problem()`](../../app/Support/RequestApproval.php#L136) dan [`StockLedger::record()`](../../app/Support/StockLedger.php#L31) |

Stok diperiksa dua kali karena bisa berubah di antara persetujuan dan pengeluaran.

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/inventaris/assets` | [`AssetController::index()`](../../app/Http/Controllers/Admin/Inventaris/AssetController.php#L17) | [`admin.inventaris.assets.index`](../../resources/views/admin/inventaris/assets/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/inventaris/assets` | [`AssetController::store()`](../../app/Http/Controllers/Admin/Inventaris/AssetController.php#L39) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/inventaris/assets/create` | [`AssetController::create()`](../../app/Http/Controllers/Admin/Inventaris/AssetController.php#L34) | [`admin.inventaris.assets.form`](../../resources/views/admin/inventaris/assets/form.blade.php) |
| Membuka detail | `GET` `/admin/inventaris/assets/{asset}` | [`AssetController::show()`](../../app/Http/Controllers/Admin/Inventaris/AssetController.php#L47) | [`admin.inventaris.assets.show`](../../resources/views/admin/inventaris/assets/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/inventaris/assets/{asset}` | [`AssetController::update()`](../../app/Http/Controllers/Admin/Inventaris/AssetController.php#L59) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/admin/inventaris/assets/{asset}/edit` | [`AssetController::edit()`](../../app/Http/Controllers/Admin/Inventaris/AssetController.php#L54) | [`admin.inventaris.assets.form`](../../resources/views/admin/inventaris/assets/form.blade.php) |
| Menampilkan daftar | `GET` `/admin/inventaris/categories` | [`CategoryController::index()`](../../app/Http/Controllers/Admin/Inventaris/CategoryController.php#L21) | [`admin.inventaris.categories.index`](../../resources/views/admin/inventaris/categories/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/inventaris/categories/{type}` | [`CategoryController::store()`](../../app/Http/Controllers/Admin/Inventaris/CategoryController.php#L37) | kembali ke halaman sebelumnya atau daftar |
| Menyimpan perubahan | `PUT` `/admin/inventaris/categories/{type}/{id}` | [`CategoryController::update()`](../../app/Http/Controllers/Admin/Inventaris/CategoryController.php#L45) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/admin/inventaris/loans` | [`AssetLoanController::index()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L18) | [`admin.inventaris.loans.index`](../../resources/views/admin/inventaris/loans/index.blade.php) |
| Membuka detail | `GET` `/admin/inventaris/loans/{loan}` | [`AssetLoanController::show()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L35) | [`admin.inventaris.loans.show`](../../resources/views/admin/inventaris/loans/show.blade.php) |
| Membatalkan peminjaman yang sudah disetujui | `POST` `/admin/inventaris/loans/{loan}/cancel` | [`AssetLoanController::cancel()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L63) | kembali ke halaman sebelumnya atau daftar |
| Menyerahkan aset ke peminjam | `POST` `/admin/inventaris/loans/{loan}/issue` | [`AssetLoanController::issue()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L42) | kembali ke halaman sebelumnya atau daftar |
| Mencatat aset kembali beserta kondisinya | `POST` `/admin/inventaris/loans/{loan}/return` | [`AssetLoanController::return()`](../../app/Http/Controllers/Admin/Inventaris/AssetLoanController.php#L73) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/admin/inventaris/stock-requests` | [`StockRequestController::index()`](../../app/Http/Controllers/Admin/Inventaris/StockRequestController.php#L17) | [`admin.inventaris.stock-requests.index`](../../resources/views/admin/inventaris/stock-requests/index.blade.php) |
| Mengeluarkan stok ATK | `POST` `/admin/inventaris/stock-requests/{stockRequest}/issue` | [`StockRequestController::issue()`](../../app/Http/Controllers/Admin/Inventaris/StockRequestController.php#L34) | kembali ke halaman sebelumnya atau daftar |
| Membatalkan permintaan yang sudah disetujui | `POST` `/admin/inventaris/stock-requests/{stockRequest}/reject` | [`StockRequestController::reject()`](../../app/Http/Controllers/Admin/Inventaris/StockRequestController.php#L60) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/admin/inventaris/supply-items` | [`SupplyItemController::index()`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php#L18) | [`admin.inventaris.supply-items.index`](../../resources/views/admin/inventaris/supply-items/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/inventaris/supply-items` | [`SupplyItemController::store()`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php#L39) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/inventaris/supply-items/create` | [`SupplyItemController::create()`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php#L34) | [`admin.inventaris.supply-items.form`](../../resources/views/admin/inventaris/supply-items/form.blade.php) |
| Membuka detail | `GET` `/admin/inventaris/supply-items/{supply_item}` | [`SupplyItemController::show()`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php#L55) | [`admin.inventaris.supply-items.show`](../../resources/views/admin/inventaris/supply-items/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/inventaris/supply-items/{supply_item}` | [`SupplyItemController::update()`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php#L68) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/admin/inventaris/supply-items/{supply_item}/edit` | [`SupplyItemController::edit()`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php#L63) | [`admin.inventaris.supply-items.form`](../../resources/views/admin/inventaris/supply-items/form.blade.php) |
| Menambah atau menyesuaikan stok | `POST` `/admin/inventaris/supply-items/{supply_item}/stock` | [`SupplyItemController::updateStock()`](../../app/Http/Controllers/Admin/Inventaris/SupplyItemController.php#L77) | kembali ke halaman sebelumnya atau daftar |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/pegawai/asset-loans` | [`AssetLoanRequestController::index()`](../../app/Http/Controllers/Pegawai/AssetLoanRequestController.php#L14) | [`pegawai.asset-loans.index`](../../resources/views/pegawai/asset-loans/index.blade.php) |
| Menyimpan data baru | `POST` `/pegawai/asset-loans` | [`AssetLoanRequestController::store()`](../../app/Http/Controllers/Pegawai/AssetLoanRequestController.php#L32) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/pegawai/asset-loans/create` | [`AssetLoanRequestController::create()`](../../app/Http/Controllers/Pegawai/AssetLoanRequestController.php#L25) | [`pegawai.asset-loans.create`](../../resources/views/pegawai/asset-loans/create.blade.php) |
| Membuka detail | `GET` `/pegawai/asset-loans/{asset_loan}` | [`AssetLoanRequestController::show()`](../../app/Http/Controllers/Pegawai/AssetLoanRequestController.php#L55) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan daftar | `GET` `/pegawai/stock-requests` | [`StockRequestController::index()`](../../app/Http/Controllers/Pegawai/StockRequestController.php#L16) | [`pegawai.stock-requests.index`](../../resources/views/pegawai/stock-requests/index.blade.php) |
| Menyimpan data baru | `POST` `/pegawai/stock-requests` | [`StockRequestController::store()`](../../app/Http/Controllers/Pegawai/StockRequestController.php#L36) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/pegawai/stock-requests/create` | [`StockRequestController::create()`](../../app/Http/Controllers/Pegawai/StockRequestController.php#L29) | [`pegawai.stock-requests.create`](../../resources/views/pegawai/stock-requests/create.blade.php) |
| Membuka detail | `GET` `/pegawai/stock-requests/{stock_request}` | [`StockRequestController::show()`](../../app/Http/Controllers/Pegawai/StockRequestController.php#L77) | kembali ke halaman sebelumnya atau daftar |

## Cara menguji

[`tests/Feature/InventoryFlowTest.php`](../../tests/Feature/InventoryFlowTest.php) dan [`tests/Feature/ApprovalFlowTest.php`](../../tests/Feature/ApprovalFlowTest.php).
