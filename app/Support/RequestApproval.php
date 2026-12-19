<?php

namespace App\Support;

use App\Models\ApprovalLog;
use App\Models\AssetLoan;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\OfficialTravelRequest;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\User;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan pengajuan pegawai. Pejabat memutuskan lewat Inbox Persetujuan,
 * lalu admin modul melaksanakan pengajuan yang sudah disetujui.
 */
class RequestApproval
{
    public const TYPES = [
        'asset-loan' => AssetLoan::class,
        'vehicle-request' => VehicleRequest::class,
        'room-booking' => RoomBooking::class,
        'stock-request' => StockRequest::class,
        'travel-request' => OfficialTravelRequest::class,
        'vehicle-expense' => VehicleExpense::class,
        'cash-request' => CashRequest::class,
        'event' => Event::class,
    ];

    /**
     * Uang dan surat tugas perjalanan dinas hanya diputuskan Kepala Bagian selaku kuasa pengguna anggaran
     * (Perbup Probolinggo 61/2023 Pasal 7 dan 9). Jenis lain juga boleh diputuskan Kasubbag.
     */
    public static function canDecide(string $type, User $user): bool
    {
        return ! in_array($type, ['cash-request', 'travel-request'], true) || $user->hasAnyRole(['super_admin', 'kepala_bagian']);
    }

    /** Biaya kendaraan dan perjalanan dinas baru diputuskan pejabat setelah diperiksa admin. */
    private static function pendingStatus(string $class): string
    {
        return in_array($class, [VehicleExpense::class, OfficialTravelRequest::class], true) ? 'verified' : 'submitted';
    }

    /** Pemohon, pemeriksa bukti biaya, dan peserta perjalanan tidak boleh ikut memutuskan. */
    public static function isInvolved(Model $model, User $user): bool
    {
        return (int) $model->requester_user_id === (int) $user->id
            || ($model instanceof VehicleExpense && (int) $model->verified_by_user_id === (int) $user->id)
            || ($model instanceof OfficialTravelRequest && ((int) $model->verified_by_user_id === (int) $user->id || $model->participants->contains('user_id', $user->id)));
    }

    /**
     * Pengajuan yang bisa diputuskan user, satu per satu. Jumlahnya sama dengan pendingCount().
     *
     * @return array<string, Collection<int, Model>> jenis => pengajuan
     */
    public static function pendingItems(User $user): array
    {
        $types = array_filter(self::TYPES, fn (string $type) => self::canDecide($type, $user), ARRAY_FILTER_USE_KEY);

        return array_map(fn (string $class) => $class::with([...RecordLabel::relations(new $class), ...($class === OfficialTravelRequest::class ? ['participants'] : [])])
            ->where('status', self::pendingStatus($class))->get()->reject(fn (Model $item) => self::isInvolved($item, $user))->values(), $types);
    }

    /** Jumlah pengajuan yang bisa diputuskan user (tidak termasuk miliknya sendiri). */
    public static function pendingCount(User $user): int
    {
        return collect(self::TYPES)->except(['vehicle-expense', 'travel-request'])->filter(fn ($class, $type) => self::canDecide($type, $user))->sum(fn ($class) => $class::where('status', 'submitted')->where($class === Event::class ? 'coordinator_user_id' : 'requester_user_id', '!=', $user->id)->count())
            + (self::canDecide('travel-request', $user) ? OfficialTravelRequest::with('participants')->where('status', 'verified')->get()->reject(fn ($travel) => self::isInvolved($travel, $user))->count() : 0)
            + VehicleExpense::where('status', 'verified')->get(['id', 'recorded_by_user_id', 'verified_by_user_id'])->reject(fn ($expense) => self::isInvolved($expense, $user))->count();
    }

    /** Simpan keputusan. Mengembalikan pesan kesalahan, atau null bila berhasil. */
    public static function decide(string $type, int $id, User $user, bool $approve, ?string $note): ?string
    {
        if (! self::canDecide($type, $user)) {
            return 'Pengajuan uang dan perjalanan dinas hanya bisa diputuskan Kepala Bagian.';
        }

        return DB::transaction(function () use ($type, $id, $user, $approve, $note) {
            $model = self::TYPES[$type]::lockForUpdate()->findOrFail($id);
            if ($model->status !== self::pendingStatus($model::class)) {
                return 'Pengajuan ini sudah diproses.';
            }
            if (self::isInvolved($model, $user)) {
                return 'Anda tidak bisa memutuskan pengajuan yang Anda buat atau periksa sendiri. Minta pejabat lain atau Super Admin.';
            }
            if ($approve && ($problem = self::problem($model))) {
                return $problem;
            }

            $status = $approve ? 'approved' : 'rejected';
            $model->update(['status' => $status] + ($approve
                ? ['approved_by' => $user->id, 'approved_at' => now()]
                : ['rejection_reason' => $note]));
            if ($approve && $model instanceof StockRequest) {
                foreach ($model->items as $item) {
                    $item->update(['approved_quantity' => $item->requested_quantity]);
                }
            }
            if ($approve && $model instanceof Event) {
                $model->reserveRoom($user);
            }
            if ($approve && $model instanceof OfficialTravelRequest) {
                $model->issueAssignment($user);
            }
            self::log($model, $user, $status, $note);

            return null;
        });
    }

    /** Admin modul membatalkan pengajuan yang sudah disetujui tetapi tidak bisa dilaksanakan. */
    public static function cancel(Model $model, User $user, string $reason): bool
    {
        if (! in_array($model->status, $model instanceof RoomBooking ? RoomBooking::HOLDING_STATUSES : ['approved'], true)) {
            return false;
        }
        DB::transaction(function () use ($model, $user, $reason) {
            $model->update(['status' => 'cancelled', 'rejection_reason' => $reason]);
            self::log($model, $user, 'cancelled', $reason);
        });

        return true;
    }

    /** Alasan pengajuan tidak bisa disetujui saat ini. */
    private static function problem(Model $model): ?string
    {
        if ($model instanceof Event) {
            if ($model->starts_at->isPast()) {
                return 'Jadwal kegiatan ini sudah lewat. Tolak saja, lalu minta admin protokol mengajukan jadwal baru.';
            }

            return $model->room_id ? self::problem(new RoomBooking($model->only(['room_id', 'starts_at', 'ends_at']))) : null;
        }
        if ($model instanceof OfficialTravelRequest) {
            return $model->isTooLate() ? 'Tanggal berangkatnya sudah lewat, surat tugas tidak bisa terbit mundur. Tolak saja supaya jadwalnya diperbaiki.' : null;
        }
        if ($model instanceof RoomBooking) {
            $room = Room::lockForUpdate()->findOrFail($model->room_id);
            if ($model->ends_at->isPast()) {
                return 'Jadwal booking ini sudah lewat. Tolak saja, lalu minta pemohon mengajukan jadwal baru.';
            }
            if ($room->status !== 'active') {
                return $room->name.' sedang tidak bisa dibooking ('.$room->statusLabel().').';
            }
            $other = $model->conflict();

            return $other ? "Jadwal ruangan bentrok dengan {$other->booking_number}." : null;
        }
        if ($model instanceof AssetLoan) {
            if (in_array($model->asset->status, ['maintenance', 'retired'], true)) {
                return 'Aset tidak bisa dipinjam karena statusnya '.$model->asset->statusLabel().'.';
            }
            $other = AssetLoan::where('asset_id', $model->asset_id)->whereKeyNot($model->id)->whereIn('status', ['approved', 'issued'])
                ->where('starts_at', '<', $model->expected_return_at)->where('expected_return_at', '>', $model->starts_at)->first();

            return $other ? "Aset sudah dipinjam pada jadwal itu ({$other->loan_number})." : null;
        }
        if ($model instanceof StockRequest) {
            $short = $model->items()->with('supplyItem')->get()->filter(fn ($i) => $i->requested_quantity > ($i->supplyItem->current_stock ?? 0));

            return $short->isEmpty() ? null : 'Stok tidak cukup: '.$short->map(fn ($i) => ($i->supplyItem->name ?? '-').' (sisa '.(float) ($i->supplyItem->current_stock ?? 0).')')->join(', ').'.';
        }

        return null;
    }

    private static function log(Model $model, User $user, string $decision, ?string $note): void
    {
        ApprovalLog::create([
            'subject_type' => $model::class, 'subject_id' => $model->id,
            'approver_user_id' => $user->id, 'decision' => $decision, 'note' => $note,
        ]);
        ActivityLogger::log('approval.'.array_search($model::class, self::TYPES, true).'.'.$decision, $model, trim(($model->request_number ?? $model->loan_number ?? $model->booking_number ?? $model->event_number ?? $model->expense_number ?? '#'.$model->id).($note ? '. Catatan: '.$note : '')));
    }
}
