<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleExpense extends Model
{
    use HasDocuments;

    const TYPE_LABELS = ['fuel' => 'BBM / pengisian daya', 'service' => 'Servis berkala', 'repair' => 'Perbaikan', 'tax' => 'Pajak / STNK', 'toll' => 'Tol / parkir', 'other' => 'Lainnya'];

    /** Jenis yang boleh dicatat pengemudi selama perjalanan. */
    const DRIVER_TYPES = ['fuel', 'toll', 'repair', 'other'];

    /** Masuk kartu pemeliharaan (Permendagri 19/2016 Pasal 324) dan pagu pemeliharaan. BBM punya jatah liter sendiri. */
    const MAINTENANCE_TYPES = ['service', 'repair'];

    /** Hanya BBM nonsubsidi untuk kendaraan dinas. */
    const FUEL_TYPES = ['Pertamax', 'Pertamax Green', 'Pertamax Turbo', 'Dexlite', 'Pertamina Dex', 'Nonsubsidi lain', 'Listrik (kWh)'];

    const STATUS_LABELS = ['submitted' => 'Menunggu Verifikasi', 'verified' => 'Menunggu Persetujuan', 'approved' => 'Belum Dibayar', 'paid' => 'Sudah Dibayar', 'rejected' => 'Ditolak'];

    /** Bukti yang sudah dicocokkan admin, jadi masuk kartu kendaraan dan laporan. */
    const COUNTED_STATUSES = ['verified', 'approved', 'paid'];

    protected $fillable = [
        'vehicle_id', 'vehicle_assignment_id', 'recorded_by_user_id', 'type', 'spent_on', 'odometer', 'cost', 'receipt_number', 'description',
        'vendor', 'materials', 'fuel_type', 'liters', 'no_receipt_reason', 'status', 'verified_by_user_id', 'verified_at', 'rejection_reason',
        'approved_by', 'approved_at', 'paid_on', 'payment_reference', 'paid_by_user_id',
    ];

    protected $casts = ['spent_on' => 'date', 'cost' => 'float', 'odometer' => 'float', 'liters' => 'float', 'verified_at' => 'datetime', 'approved_at' => 'datetime', 'paid_on' => 'date'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(VehicleAssignment::class, 'vehicle_assignment_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /** Pencatat biaya diperlakukan sebagai pemohon di Inbox Persetujuan. */
    public function requester(): BelongsTo
    {
        return $this->recorder();
    }

    protected function requesterUserId(): Attribute
    {
        return Attribute::get(fn () => $this->recorded_by_user_id);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->whereIn('status', self::COUNTED_STATUSES);
    }

    /** Km per liter sejak pengisian sebelumnya, atau null bila belum bisa dihitung. */
    public function efficiency(): ?float
    {
        if ($this->type !== 'fuel' || ! $this->liters || ! $this->odometer) {
            return null;
        }
        $previous = self::where('vehicle_id', $this->vehicle_id)->where('type', 'fuel')->whereKeyNot($this->id)->where('status', '!=', 'rejected')
            ->where('odometer', '<', $this->odometer)->max('odometer');

        return $previous === null ? null : round(($this->odometer - (float) $previous) / $this->liters, 1);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return ['submitted' => 'badge-warning', 'verified' => 'badge-info', 'approved' => 'badge-warning', 'paid' => 'badge-success', 'rejected' => 'badge-danger'][$this->status] ?? 'badge-muted';
    }

    public static function rupiah(float|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
