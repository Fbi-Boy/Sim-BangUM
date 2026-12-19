<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Vehicle extends Model
{
    use HasDocuments;

    /** Permendagri 19/2016 Pasal 304 ayat (1). */
    const CATEGORY_LABELS = ['operational' => 'Kendaraan dinas operasional', 'official' => 'Kendaraan dinas jabatan', 'personal' => 'Kendaraan perorangan dinas'];

    /** Dokumen yang wajib dihimpun menurut Permendagri 19/2016 Pasal 308 ayat (1), kartu pemeliharaan dibuat otomatis. */
    const DOCUMENT_KINDS = ['BPKB', 'STNK', 'BAST / surat pernyataan tanggung jawab', 'Dokumen lain'];

    const STATUS_LABELS = ['available' => 'Tersedia', 'in_use' => 'Sedang Dipakai', 'maintenance' => 'Perawatan', 'retired' => 'Tidak Dipakai Lagi'];

    /** "attention" bukan status tersimpan: pajak, STNK, atau servis sudah dekat atau lewat. */
    const FILTER_LABELS = self::STATUS_LABELS + ['attention' => 'Perlu Perhatian'];

    protected $fillable = [
        'license_plate', 'make', 'model', 'manufacture_year', 'passenger_capacity', 'status',
        'odometer', 'tax_due_on', 'stnk_expires_on', 'next_service_on', 'next_service_km', 'notes',
        'category', 'item_code', 'engine_cc', 'color', 'chassis_number', 'engine_number', 'bpkb_number', 'equipment', 'annual_budget', 'km_per_liter', 'monthly_fuel_liters',
    ];

    protected $casts = ['annual_budget' => 'float', 'km_per_liter' => 'float', 'odometer' => 'float', 'next_service_km' => 'float', 'tax_due_on' => 'date', 'stnk_expires_on' => 'date', 'next_service_on' => 'date'];

    public function requests(): HasMany
    {
        return $this->hasMany(VehicleRequest::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VehicleAssignment::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(VehicleExpense::class);
    }

    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return match (true) {
            $status === 'attention' => $query->where('status', '!=', 'retired')->where(fn ($q) => $q
                ->whereDate('tax_due_on', '<=', now()->addDays(30))
                ->orWhereDate('stnk_expires_on', '<=', now()->addDays(30))
                ->orWhereDate('next_service_on', '<=', now()->addDays(14))
                ->orWhereColumn('odometer', '>=', 'next_service_km')),
            isset(self::STATUS_LABELS[$status]) => $query->where('status', $status),
            default => $query,
        };
    }

    /** @return list<string> */
    public function reminders(): array
    {
        if ($this->status === 'retired') {
            return [];
        }
        $reminders = [];
        foreach (['tax_due_on' => ['Pajak tahunan', 30], 'stnk_expires_on' => ['STNK', 30], 'next_service_on' => ['Servis', 14]] as $field => [$label, $days]) {
            if ($this->$field && $this->$field->lte(now()->addDays($days))) {
                $reminders[] = $label.($this->$field->lt(today()) ? ' sudah lewat ' : ' jatuh tempo ').$this->$field->format('d/m/Y');
            }
        }
        if ($this->next_service_km !== null && $this->odometer >= $this->next_service_km) {
            $reminders[] = 'Sudah mencapai km servis '.self::km($this->next_service_km);
        }

        return $reminders;
    }

    /** Liter BBM pada satu bulan, termasuk yang masih menunggu verifikasi. */
    public function fuelLitersIn(Carbon $month): float
    {
        return (float) $this->expenses()->where('type', 'fuel')->where('status', '!=', 'rejected')
            ->whereYear('spent_on', $month->year)->whereMonth('spent_on', $month->month)->sum('liters');
    }

    /** Km kendaraan tidak pernah mundur. */
    public function raiseOdometer(float|string|null $odometer): void
    {
        if ($odometer !== null && (float) $odometer > $this->odometer) {
            $this->update(['odometer' => $odometer]);
        }
    }

    public function displayName(): string
    {
        return trim($this->license_plate.' '.$this->make.' '.$this->model);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return ['available' => 'badge-success', 'in_use' => 'badge-info', 'maintenance' => 'badge-warning', 'retired' => 'badge-danger'][$this->status] ?? 'badge-muted';
    }

    public static function km(float|string|null $value): string
    {
        return $value === null ? '-' : rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',').' km';
    }
}
