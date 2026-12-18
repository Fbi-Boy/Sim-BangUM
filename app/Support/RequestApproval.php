<?php

namespace App\Support;

use App\Models\ApprovalLog;
use App\Models\AssetLoan;
use App\Models\OfficialTravelRequest;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\User;
use App\Models\VehicleRequest;
use Illuminate\Database\Eloquent\Model;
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
    ];

    /** Jumlah pengajuan yang bisa diputuskan user (tidak termasuk miliknya sendiri). */
    public static function pendingCount(User $user): int
    {
        return collect(self::TYPES)->sum(fn ($class) => $class::where('status', 'submitted')->where('requester_user_id', '!=', $user->id)->count());
    }

    /** Simpan keputusan. Mengembalikan pesan kesalahan, atau null bila berhasil. */
    public static function decide(string $type, int $id, User $user, bool $approve, ?string $note): ?string
    {
        return DB::transaction(function () use ($type, $id, $user, $approve, $note) {
            $model = self::TYPES[$type]::lockForUpdate()->findOrFail($id);
            if ($model->status !== 'submitted') {
                return 'Pengajuan ini sudah diproses.';
            }
            if ((int) $model->requester_user_id === (int) $user->id) {
                return 'Anda tidak bisa memutuskan pengajuan sendiri. Minta pejabat lain atau Super Admin.';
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
            self::log($model, $user, $status, $note);

            return null;
        });
    }

    /** Admin modul membatalkan pengajuan yang sudah disetujui tetapi tidak bisa dilaksanakan. */
    public static function cancel(Model $model, User $user, string $reason): bool
    {
        if ($model->status !== 'approved') {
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
        if ($model instanceof RoomBooking) {
            $other = RoomBooking::where('room_id', $model->room_id)->whereKeyNot($model->id)->whereIn('status', ['approved', 'in_use'])
                ->where('starts_at', '<', $model->ends_at)->where('ends_at', '>', $model->starts_at)->first();

            return $other ? "Jadwal ruangan bentrok dengan {$other->booking_number}." : null;
        }
        if ($model instanceof AssetLoan) {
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
        ActivityLogger::log('approval.'.array_search($model::class, self::TYPES, true).'.'.$decision, $model, 'Catatan: '.($note ?? '-'));
    }
}
