<?php

namespace App\Support;

use App\Models\ArchiveRecord;
use App\Models\AssetLoan;
use App\Models\BmdAsset;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\EventTask;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\OfficialTravelRequest;
use App\Models\OutgoingLetter;
use App\Models\RoomBooking;
use App\Models\SecurityThreat;
use App\Models\StockRequest;
use App\Models\SupplyItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use Illuminate\Database\Eloquent\Builder;

/** Pekerjaan yang menunggu tindakan user, per menu. Angka di sidebar dan isi notifikasi berasal dari sini. */
class TaskCounts
{
    /** @return array<string, int> nama route => jumlah */
    public static function for(User $user): array
    {
        $counts = array_map(fn (array $queries) => array_sum(array_map(fn (Builder $query) => $query->count(), $queries)), self::queries($user));
        if ($user->hasAnyRole(DispositionHierarchy::DISPOSER_ROLES)) {
            $counts['pejabat.approvals.index'] = RequestApproval::pendingCount($user);
        }

        return $counts;
    }

    /**
     * Inbox Persetujuan tidak ada di sini karena aturannya per pengajuan, lihat RequestApproval::pendingItems().
     *
     * @return array<string, list<Builder>> nama route => data yang menunggu
     */
    public static function queries(User $user): array
    {
        $queries = ['dispositions.index' => [LetterDisposition::forUser($user->id)->whereIn('status', LetterDisposition::WORKABLE_STATUSES)]];
        if ($user->hasAnyRole(['super_admin', 'kepala_bagian'])) {
            $queries['pejabat.dispositions.index'] = [IncomingLetter::awaitingDispositionBy($user)];
            $queries['pejabat.outgoing-letters.index'] = [OutgoingLetter::where('status', 'submitted')->where('created_by_user_id', '!=', $user->id)];
        }
        if ($user->hasAnyRole(DispositionHierarchy::DISPOSER_ROLES)) {
            $queries['pejabat.reviews.index'] = [LetterDisposition::query()->fromUser($user->id)->submitted()];
        }
        if ($user->hasAnyRole(['super_admin', 'petugas_arsip'])) {
            $queries['admin.arsip.ready-letters.index'] = [IncomingLetter::readyForArchive(), OutgoingLetter::readyForArchive()];
            $queries['admin.arsip.records.index'] = [ArchiveRecord::withStatus('due')];
        }
        if ($user->hasAnyRole(['super_admin', 'admin_inventaris'])) {
            $queries['admin.inventaris.loans.index'] = [AssetLoan::withStatus('approved'), AssetLoan::withStatus('overdue')];
            $queries['admin.inventaris.supply-items.index'] = [SupplyItem::withStockState('low'), SupplyItem::withStockState('empty')];
            $queries['admin.inventaris.stock-requests.index'] = [StockRequest::where('status', 'approved')];
        }
        if ($user->hasAnyRole(['super_admin', 'pengurus_bmd'])) {
            $queries['admin.barang-daerah.assets.index'] = [BmdAsset::filtered('unclassified')];
        }
        if ($user->hasAnyRole(['super_admin', 'admin_kendaraan'])) {
            $queries['admin.kendaraan.requests.index'] = [VehicleRequest::where('status', 'approved')];
            $queries['admin.kendaraan.expenses.index'] = [VehicleExpense::where('status', 'submitted')];
            $queries['admin.kendaraan.vehicles.index'] = [Vehicle::withStatus('attention')];
        }
        if ($user->hasAnyRole(['super_admin', 'admin_fasilitas'])) {
            $queries['admin.fasilitas.bookings.index'] = [RoomBooking::withStatus('approved'), RoomBooking::withStatus('check')];
        }
        if ($user->hasAnyRole(['super_admin', 'admin_protokol'])) {
            $queries['admin.protokol.events.index'] = [Event::withStatus('report')];
        }
        if ($user->hasAnyRole(['super_admin', 'admin_perjalanan_dinas'])) {
            $queries['admin.perjalanan-dinas.requests.index'] = [OfficialTravelRequest::where('status', 'submitted')];
        }
        if ($user->hasRole('super_admin')) {
            $queries['super-admin.users.index'] = [User::withStatus('waiting')];
            $queries['super-admin.security.index'] = [SecurityThreat::unresolved()];
        }
        $queries['event-tasks.index'] = [EventTask::releasedTo($user)->where('status', '!=', 'completed')];
        if ($user->hasAnyRole(['super_admin', 'bendahara'])) {
            $queries['admin.keuangan.cash-requests.index'] = [CashRequest::whereIn('status', ['approved', 'reported'])];
            $queries['admin.keuangan.vehicle-payments.index'] = [VehicleExpense::where('status', 'approved')];
        }
        $menus = RequestMenus::for($user);
        if (in_array('cash-requests', $menus, true)) {
            $queries['pegawai.cash-requests.index'] = [CashRequest::where('requester_user_id', $user->id)->where('status', 'paid')->whereNull('official_travel_request_id')];
        }
        if (in_array('travel-requests', $menus, true)) {
            $queries['pegawai.travel-requests.index'] = [OfficialTravelRequest::where('requester_user_id', $user->id)->where(fn ($q) => $q->where('status', 'rejected')->orWhere(fn ($q) => $q->withStatus('report')))];
        }
        if ($user->hasRole('pengemudi')) {
            $queries['pengemudi.tasks.index'] = [VehicleAssignment::where('driver_user_id', $user->id)->released()->where('status', '!=', 'returned')];
        }

        return $queries;
    }
}
