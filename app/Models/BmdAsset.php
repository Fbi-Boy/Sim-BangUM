<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Barang Milik Daerah. Kolom bmd_code berisi NIBAR.
 * Golongan dan kode barang mengikuti Permendagri 108/2016, pembukuan mengikuti Permendagri 47/2021.
 */
class BmdAsset extends Model
{
    use HasDocuments;

    const GROUPS = [
        '1.3.1' => 'Tanah',
        '1.3.2' => 'Peralatan dan Mesin',
        '1.3.3' => 'Gedung dan Bangunan',
        '1.3.4' => 'Jalan, Jaringan dan Irigasi',
        '1.3.5' => 'Aset Tetap Lainnya',
        '1.3.6' => 'Konstruksi Dalam Pengerjaan',
        '1.5.2' => 'Kemitraan dengan Pihak Ketiga',
        '1.5.3' => 'Aset Tidak Berwujud',
        '1.5.4' => 'Aset Lain-lain',
    ];

    /** Data khusus tiap golongan. @var array<string, array<string, string>> */
    const DETAIL_FIELDS = [
        '1.3.1' => ['area' => 'Luas (m²)', 'address' => 'Letak / alamat', 'rights' => 'Status hak', 'certificate_number' => 'Nomor sertifikat', 'certificate_date' => 'Tanggal sertifikat', 'usage' => 'Penggunaan'],
        '1.3.2' => ['brand' => 'Merek / tipe', 'size' => 'Ukuran / CC', 'material' => 'Bahan', 'factory_number' => 'Nomor pabrik / seri', 'frame_number' => 'Nomor rangka', 'engine_number' => 'Nomor mesin', 'plate_number' => 'Nomor polisi', 'ownership_number' => 'Nomor BPKB'],
        '1.3.3' => ['construction' => 'Konstruksi (bertingkat / beton)', 'floor_area' => 'Luas lantai (m²)', 'address' => 'Letak / alamat', 'building_document' => 'Nomor dokumen gedung', 'land_status' => 'Status tanah', 'land_code' => 'NIBAR tanah'],
        '1.3.4' => ['construction' => 'Konstruksi', 'length' => 'Panjang (km)', 'width' => 'Lebar (m)', 'area' => 'Luas (m²)', 'address' => 'Letak / lokasi', 'building_document' => 'Nomor dokumen', 'land_status' => 'Status tanah', 'land_code' => 'NIBAR tanah'],
        '1.3.5' => ['title' => 'Judul / jenis', 'creator' => 'Pencipta / asal daerah', 'specification' => 'Spesifikasi', 'material' => 'Bahan', 'size' => 'Ukuran'],
        '1.3.6' => ['construction' => 'Jenis bangunan / konstruksi', 'area' => 'Luas (m²)', 'address' => 'Letak / lokasi', 'contract_number' => 'Nomor kontrak', 'started_on' => 'Tanggal mulai', 'progress' => 'Kemajuan fisik (%)', 'land_status' => 'Status tanah'],
        '1.5.2' => ['partner' => 'Mitra', 'form' => 'Bentuk kerja sama', 'period' => 'Jangka waktu', 'contract_number' => 'Nomor perjanjian'],
        '1.5.3' => ['kind' => 'Jenis (aplikasi, lisensi, hak cipta)', 'creator' => 'Pencipta / penyedia', 'period' => 'Masa berlaku'],
        '1.5.4' => ['specification' => 'Spesifikasi', 'origin' => 'Asal golongan sebelumnya'],
    ];

    /** Cara perolehan menurut Permendagri 47/2021 Pasal 7. */
    const ACQUISITION_METHODS = [
        'purchase' => 'Pembelian / pengadaan APBD',
        'grant' => 'Hibah / sumbangan',
        'contract' => 'Pelaksanaan perjanjian / kontrak',
        'regulation' => 'Ketentuan perundang-undangan',
        'court' => 'Putusan pengadilan',
        'divestment' => 'Divestasi',
        'inventory' => 'Hasil inventarisasi',
        'exchange' => 'Tukar-menukar',
        'deletion_cancelled' => 'Pembatalan penghapusan',
        'other' => 'Perolehan lainnya',
    ];

    const CONDITION_LABELS = ['good' => 'Baik', 'minor_damage' => 'Rusak Ringan', 'major_damage' => 'Rusak Berat'];

    const STATUS_LABELS = ['active' => 'Aktif', 'missing' => 'Tidak Ditemukan', 'deleted' => 'Dihapuskan'];

    /** Sebab penghapusan menurut Permendagri 47/2021 Pasal 45. */
    const DELETION_REASONS = [
        'transfer' => 'Pengalihan status penggunaan',
        'sale' => 'Pemindahtanganan (jual, hibah, tukar-menukar, penyertaan modal)',
        'court' => 'Putusan pengadilan',
        'regulation' => 'Ketentuan perundang-undangan',
        'destruction' => 'Pemusnahan',
        'other' => 'Sebab lain',
    ];

    const FILTER_LABELS = [
        'active' => 'Aktif',
        'unclassified' => 'Belum digolongkan',
        'major_damage' => 'Rusak berat',
        'inventory_due' => 'Perlu inventarisasi',
        'missing' => 'Tidak ditemukan',
        'deleted' => 'Dihapuskan',
    ];

    protected $fillable = [
        'bmd_code', 'asset_id', 'group_code', 'item_code', 'name', 'details', 'category', 'acquisition_method', 'acquired_on', 'acquisition_document',
        'year_acquired', 'acquisition_value', 'is_capitalized', 'organizational_unit_id', 'room_id', 'holder_name',
        'condition', 'bmd_status', 'last_inventoried_on', 'notes',
    ];

    protected $casts = [
        'acquisition_value' => 'decimal:2', 'details' => 'array', 'acquired_on' => 'date',
        'last_inventoried_on' => 'date', 'is_capitalized' => 'boolean',
    ];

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

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function unit()
    {
        return $this->belongsTo(OrganizationalUnit::class, 'organizational_unit_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function transactions()
    {
        return $this->hasMany(BmdTransaction::class);
    }

    /** @param array<string, mixed> $data */
    public function record(string $type, array $data): BmdTransaction
    {
        return $this->transactions()->create($data + ['type' => $type, 'group_code' => $this->group_code, 'user_id' => auth()->id()]);
    }

    /** NIBAR: kode lokasi + tahun perolehan + kode barang 12 digit + nomor urut 6 digit. */
    public static function nextNibar(string $itemCode, int $year): string
    {
        $prefix = collect([config('bmd.location_code'), $year, str_replace('.', '', $itemCode)])->filter()->implode('.').'.';
        $last = self::where('bmd_code', 'like', $prefix.'%')->lockForUpdate()->max('bmd_code');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 6, '0', STR_PAD_LEFT);
    }

    /** Inventarisasi paling sedikit 5 tahun sekali, dan setiap tahun untuk KDP (Pasal 50). */
    public function scopeInventoryDue($query)
    {
        $lastCheck = DB::raw('coalesce(last_inventoried_on, acquired_on)');

        return $query->where('bmd_status', '!=', 'deleted')->where(fn ($q) => $q
            ->whereNull($lastCheck)
            ->orWhere($lastCheck, '<', today()->subYears(5)->toDateString())
            ->orWhere(fn ($q) => $q->where('group_code', '1.3.6')->where($lastCheck, '<', today()->subYear()->toDateString())));
    }

    public function scopeFiltered($query, ?string $filter)
    {
        return match ($filter) {
            'active', 'missing', 'deleted' => $query->where('bmd_status', $filter),
            'unclassified' => $query->whereNull('group_code')->where('bmd_status', '!=', 'deleted'),
            'major_damage' => $query->where('condition', 'major_damage')->where('bmd_status', '!=', 'deleted'),
            'inventory_due' => $query->inventoryDue(),
            default => $query,
        };
    }

    public function isDeleted(): bool
    {
        return $this->bmd_status === 'deleted';
    }

    public function groupLabel(): string
    {
        return self::GROUPS[$this->group_code] ?? 'Belum digolongkan';
    }

    public function conditionLabel(): string
    {
        return self::CONDITION_LABELS[$this->condition] ?? $this->condition;
    }

    public function conditionBadge(): string
    {
        return match ($this->condition) {
            'good' => 'badge-success',
            'minor_damage' => 'badge-warning',
            default => 'badge-danger',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->bmd_status] ?? $this->bmd_status;
    }

    public function statusBadge(): string
    {
        return match ($this->bmd_status) {
            'active' => 'badge-success',
            'missing' => 'badge-warning',
            default => 'badge-danger',
        };
    }

    public static function rupiah(float|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
