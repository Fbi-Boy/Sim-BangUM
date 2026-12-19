<?php

namespace App\Models;

use App\Models\Concerns\HasDocuments;
use App\Support\TravelCost;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Perjalanan dinas: diperiksa admin, disetujui Kepala Bagian, dibayar bendahara, lalu dipertanggungjawabkan. */
class OfficialTravelRequest extends Model
{
    use HasDocuments;

    const TYPE_LABELS = ['duty' => 'Rapat, koordinasi, atau kunjungan', 'training' => 'Pendidikan dan pelatihan'];

    const SCOPE_LABELS = ['outside' => 'Luar Kabupaten Probolinggo', 'local' => 'Dalam Kabupaten Probolinggo'];

    const TRANSPORT_LABELS = ['dinas' => 'Kendaraan dinas', 'darat' => 'Bus, travel, atau mobil', 'kereta' => 'Kereta api', 'udara' => 'Pesawat', 'laut' => 'Kapal laut'];

    const STATUS_LABELS = [
        'submitted' => 'Diperiksa Admin', 'verified' => 'Menunggu Kabag', 'approved' => 'Disetujui', 'reported' => 'LPJ Diperiksa',
        'completed' => 'Selesai', 'rejected' => 'Perlu Diperbaiki', 'cancelled' => 'Dibatalkan',
    ];

    /** "report" bukan status tersimpan: perjalanannya sudah selesai tetapi belum ada LPJ. */
    const FILTER_LABELS = ['submitted' => 'Perlu Diperiksa', 'report' => 'Perlu LPJ'] + self::STATUS_LABELS;

    protected $fillable = [
        'request_number', 'requester_user_id', 'purpose', 'destination', 'departure_at', 'return_at', 'transport_mode', 'status', 'approved_by', 'approved_at', 'rejection_reason',
        'basis', 'purpose_type', 'scope', 'province', 'verified_by_user_id', 'verified_at', 'assignment_number', 'actual_return_at', 'report_notes', 'reported_at',
    ];

    protected $casts = [
        'departure_at' => 'datetime', 'return_at' => 'datetime', 'approved_at' => 'datetime', 'verified_at' => 'datetime',
        'actual_return_at' => 'datetime', 'reported_at' => 'datetime',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(OfficialTravelParticipant::class);
    }

    /** Uang perjalanan ini di bendahara. */
    public function cash(): HasOne
    {
        return $this->hasOne(CashRequest::class);
    }

    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return match (true) {
            $status === 'report' => $query->where('status', 'approved')->where('return_at', '<=', now()),
            $status === 'approved' => $query->where('status', 'approved')->where('return_at', '>', now()),
            isset(self::STATUS_LABELS[$status]) => $query->where('status', $status),
            default => $query,
        };
    }

    /** Perjalanan yang diajukan atau diikuti user. */
    public function scopeInvolving(Builder $query, User $user): Builder
    {
        return $query->where(fn ($q) => $q->where('requester_user_id', $user->id)->orWhereHas('participants', fn ($q) => $q->where('user_id', $user->id)));
    }

    public function days(): int
    {
        return (int) $this->departure_at->copy()->startOfDay()->diffInDays($this->return_at->copy()->startOfDay()) + 1;
    }

    public function nights(): int
    {
        return $this->days() - 1;
    }

    /** Sampai 8 jam: tanpa uang harian, cukup form kehadiran bila di dalam daerah. */
    public function isShort(): bool
    {
        return $this->departure_at->diffInMinutes($this->return_at) <= 480;
    }

    public function needsTravelOrder(): bool
    {
        return $this->scope !== 'local' || ! $this->isShort();
    }

    public function needsReport(): bool
    {
        return $this->status === 'approved' && $this->return_at->isPast();
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['submitted', 'rejected'], true);
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, ['submitted', 'verified', 'rejected'], true)
            || ($this->status === 'approved' && $this->departure_at->isFuture())
            || ($this->status === 'cancelled' && $this->cash?->status === 'paid');
    }

    /** Surat tugas harus terbit sebelum berangkat. */
    public function isTooLate(): bool
    {
        return $this->departure_at->copy()->endOfDay()->isPast();
    }

    /** Perbup 61/2023 Pasal 12 ayat (2): 5 hari kerja setelah perjalanan. Hari libur nasional tidak dihitung otomatis. */
    public function reportDeadline(): CarbonInterface
    {
        return $this->return_at->copy()->addWeekdays(5);
    }

    /** Perbup 61/2023 Pasal 12 ayat (3): pencairan paling lama 1 bulan sejak pelaksanaan. */
    public function claimDeadline(): CarbonInterface
    {
        return $this->return_at->copy()->addMonthNoOverflow();
    }

    public function total(string $suffix = 'amount'): float
    {
        return $this->participants->sum(fn ($person) => $person->total($suffix));
    }

    /** @return array<string, float> */
    public function componentTotals(string $suffix = 'amount'): array
    {
        return collect(TravelCost::COMPONENTS)->map(fn ($label, $key) => (float) $this->participants->sum("{$key}_{$suffix}"))->all();
    }

    public function schedule(): string
    {
        return $this->departure_at->format('d-m-Y H:i').' s/d '.$this->return_at->format($this->departure_at->isSameDay($this->return_at) ? 'H:i' : 'd-m-Y H:i');
    }

    public function place(): string
    {
        return $this->destination.($this->province && $this->scope !== 'local' ? ', '.$this->province : '');
    }

    public function transportLabel(): string
    {
        return self::TRANSPORT_LABELS[$this->transport_mode] ?? ucfirst($this->transport_mode ?? '-');
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->needsReport() => 'Perlu LPJ',
            $this->status === 'approved' => $this->departure_at->isPast() ? 'Sedang Berjalan' : 'Siap Berangkat',
            default => self::STATUS_LABELS[$this->status] ?? $this->status,
        };
    }

    public function statusBadge(): string
    {
        return $this->needsReport()
            ? 'badge-danger'
            : (['submitted' => 'badge-warning', 'verified' => 'badge-warning', 'approved' => 'badge-info', 'reported' => 'badge-info', 'completed' => 'badge-success', 'rejected' => 'badge-danger', 'cancelled' => 'badge-danger'][$this->status] ?? 'badge-muted');
    }

    /** Persetujuan Kepala Bagian sekaligus menerbitkan surat tugas dan meneruskan uangnya ke bendahara. */
    public function issueAssignment(User $official): void
    {
        $number = self::whereYear('approved_at', now()->year)->whereNotNull('assignment_number')->lockForUpdate()->count() + 1;
        $this->update(['assignment_number' => sprintf('090/%03d/%s/%d', $number, config('travel.office_code'), now()->year), 'rejection_reason' => null]);

        if ($this->total() > 0) {
            $this->createCash($official, $this->total(), 'approved');
        }
    }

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

    private function createCash(User $official, float $amount, string $status): CashRequest
    {
        $cash = CashRequest::create([
            'request_number' => CashRequest::nextNumber(), 'requester_user_id' => $this->requester_user_id, 'kind' => 'advance',
            'purpose' => mb_substr('Perjalanan dinas ke '.$this->destination.': '.$this->purpose, 0, 300), 'basis' => 'Surat tugas '.($this->assignment_number ?? $this->request_number),
            'amount' => $amount, 'needed_on' => $this->departure_at, 'status' => $status, 'approved_by' => $official->id, 'approved_at' => now(), 'official_travel_request_id' => $this->id,
        ]);
        $this->setRelation('cash', $cash);

        return $cash;
    }
}
