<?php

namespace App\Support;

use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\User;
use App\Models\VehicleAssignment;

/** Jumlah pekerjaan yang menunggu tindakan user, per menu di grup Tugas & Persetujuan. */
class TaskCounts
{
    /** @return array<string, int> nama route => jumlah */
    public static function for(User $user): array
    {
        $counts = ['dispositions.index' => LetterDisposition::forUser($user->id)->whereIn('status', LetterDisposition::WORKABLE_STATUSES)->count()];
        if ($user->hasAnyRole(['super_admin', 'kepala_bagian'])) {
            $counts['pejabat.dispositions.index'] = IncomingLetter::awaitingDispositionBy($user)->count();
        }
        if ($user->hasAnyRole(DispositionHierarchy::DISPOSER_ROLES)) {
            $counts['pejabat.reviews.index'] = LetterDisposition::query()->fromUser($user->id)->submitted()->count();
            $counts['pejabat.approvals.index'] = RequestApproval::pendingCount($user);
        }
        if ($user->hasRole('pengemudi')) {
            $counts['pengemudi.tasks.index'] = VehicleAssignment::where('driver_user_id', $user->id)->released()->where('status', '!=', 'returned')->count();
        }

        return $counts;
    }
}
