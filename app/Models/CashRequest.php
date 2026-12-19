<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan uang: panjar yang dipertanggungjawabkan, atau penggantian uang yang sudah dikeluarkan. */
class CashRequest extends Model
{
    use HasDocuments;

    const KIND_LABELS = ['advance' => 'Uang panjar', 'reimburse' => 'Ganti uang pribadi'];

    const STATUS_LABELS = [
        'submitted' => 'Menunggu Persetujuan',
        'approved' => 'Menunggu Pembayaran',
        'paid' => 'Belum Ada LPJ',
        'reported' => 'LPJ Diperiksa',
        'settled' => 'Selesai',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'request_number', 'requester_user_id', 'kind', 'purpose', 'basis', 'amount', 'needed_on', 'status', 'approved_by', 'approved_at', 'rejection_reason',
        'paid_on', 'payment_reference', 'paid_by_user_id', 'used_amount', 'report_notes', 'reported_at', 'settled_on', 'settlement_reference', 'settled_by_user_id',
        'official_travel_request_id',
    ];

    protected $casts = [
        'amount' => 'float', 'used_amount' => 'float', 'needed_on' => 'date', 'approved_at' => 'datetime',
        'paid_on' => 'date', 'reported_at' => 'datetime', 'settled_on' => 'date',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Terisi bila uang ini berasal dari perjalanan dinas. LPJ-nya dikirim lewat menu Perjalanan Dinas. */
    public function travel(): BelongsTo
    {
        return $this->belongsTo(OfficialTravelRequest::class, 'official_travel_request_id');
    }

    public static function nextNumber(): string
    {
        return sprintf('UANG-%d-%04d', now()->year, self::whereYear('created_at', now()->year)->lockForUpdate()->count() + 1);
    }

    /** Positif berarti sisa yang disetor, negatif berarti kekurangan yang dibayar bendahara. */
    public function difference(): float
    {
        return $this->used_amount === null ? 0.0 : round($this->amount - $this->used_amount, 2);
    }

    public function differenceLabel(): string
    {
        $difference = $this->difference();

        return match (true) {
            $difference > 0 => 'Sisa disetor '.VehicleExpense::rupiah($difference),
            $difference < 0 => 'Kurang bayar '.VehicleExpense::rupiah(abs($difference)),
            default => 'Pas, tidak ada selisih',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return ['submitted' => 'badge-warning', 'approved' => 'badge-info', 'paid' => 'badge-warning', 'reported' => 'badge-info', 'settled' => 'badge-success', 'rejected' => 'badge-danger', 'cancelled' => 'badge-danger'][$this->status] ?? 'badge-muted';
    }
}
