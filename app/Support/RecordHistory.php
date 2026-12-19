<?php

namespace App\Support;

use App\Models\ApprovalLog;
use App\Models\ArchiveRecord;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\Event;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\OfficialTravelRequest;
use App\Models\OutgoingLetter;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleRequest;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Perjalanan satu data dari dibuat sampai selesai, terbaru di atas, untuk komponen x-history.
 *
 * @phpstan-type Step array{at: CarbonInterface, time: string, name: string, by: ?string, note: ?string, tone: string, depth: int, badge: ?array{string, string}}
 */
class RecordHistory
{
    private const DECISIONS = [
        'approved' => ['Disetujui', 'success'],
        'rejected' => ['Ditolak', 'danger'],
        'cancelled' => ['Dibatalkan', 'danger'],
    ];

    /** @return list<Step> */
    public static function for(Model $model): array
    {
        $steps = match ($model::class) {
            RoomBooking::class => [self::submitted($model), ...self::decisions($model), ...self::booking($model)],
            AssetLoan::class => [self::submitted($model), ...self::decisions($model), ...self::loan($model)],
            VehicleRequest::class => [self::submitted($model), ...self::decisions($model), ...self::trip($model->assignment)],
            VehicleAssignment::class => self::trip($model),
            OfficialTravelRequest::class => [self::submitted($model), ...self::decisions($model), ...self::travel($model)],
            Event::class => [self::submitted($model), ...self::decisions($model), self::step($model->completed_at, 'Kegiatan selesai', tone: 'success')],
            OutgoingLetter::class => self::outgoing($model),
            IncomingLetter::class => self::incoming($model),
            ArchiveRecord::class => self::archive($model),
            default => [],
        };

        // Urutan tahap dipakai bila waktunya sama, jadi daftar dibalik dulu sebelum diurutkan.
        return collect($steps)->filter()->reverse()->sortByDesc(fn (array $step) => $step['at']->getTimestamp())->values()->all();
    }

    /**
     * @param  ?array{string, string}  $badge
     * @return ?Step
     */
    private static function step(?CarbonInterface $at, string $name, ?string $by = null, ?string $note = null, string $tone = 'info', int $depth = 0, ?array $badge = null, bool $dateOnly = false): ?array
    {
        if (! $at) {
            return null;
        }

        return ['at' => $dateOnly ? $at->copy()->endOfDay() : $at, 'time' => $at->format($dateOnly ? 'd-m-Y' : 'd-m-Y H:i'), 'name' => $name, 'by' => $by, 'note' => $note, 'tone' => $tone, 'depth' => $depth, 'badge' => $badge];
    }

    /** @return ?Step */
    private static function submitted(Model $model): ?array
    {
        return self::step($model->created_at, 'Diajukan', $model->requester?->name);
    }

    /**
     * Keputusan pejabat. Data lama tanpa catatan keputusan dibaca dari kolom persetujuannya.
     *
     * @return list<?Step>
     */
    private static function decisions(Model $model): array
    {
        $logs = ApprovalLog::with('approver')->where('subject_type', $model::class)->where('subject_id', $model->getKey())->oldest('id')->get();
        $steps = $logs->map(function (ApprovalLog $log): ?array {
            [$name, $tone] = self::DECISIONS[$log->decision] ?? [ucfirst($log->decision), 'info'];

            return self::step($log->created_at, $name, $log->approver?->name, $log->note, $tone);
        })->all();

        if ($model->approved_at && ! $logs->contains('decision', 'approved')) {
            $steps[] = self::step($model->approved_at, 'Disetujui', $model->approver?->name, tone: 'success');
        }
        if (in_array($model->status, ['rejected', 'cancelled'], true) && ! $logs->contains('decision', $model->status)) {
            [$name, $tone] = self::DECISIONS[$model->status];
            $steps[] = self::step($model->updated_at, $name, note: $model->rejection_reason, tone: $tone);
        }

        return $steps;
    }

    /** @return list<?Step> */
    private static function booking(RoomBooking $booking): array
    {
        $names = User::whereKey(array_filter([$booking->prepared_by_user_id, $booking->completed_by_user_id]))->pluck('name', 'id');
        $damaged = $booking->return_condition === 'needs_repair';

        return [
            self::step($booking->prepared_at, 'Ruangan siap dipakai', $names[$booking->prepared_by_user_id] ?? null),
            self::step($booking->completed_at, 'Selesai diperiksa', $names[$booking->completed_by_user_id] ?? null, self::join([$booking->return_condition ? ($damaged ? 'Perlu perbaikan' : 'Kondisi baik') : null, $booking->completion_notes]), $damaged ? 'warning' : 'success'),
        ];
    }

    /** @return list<?Step> */
    private static function loan(AssetLoan $loan): array
    {
        return [
            self::step($loan->issued_at, 'Aset diserahkan', note: 'Batas kembali '.$loan->expected_return_at->format('d-m-Y H:i')),
            self::step($loan->returned_at, $loan->returned_at?->gt($loan->expected_return_at) ? 'Dikembalikan terlambat' : 'Dikembalikan', note: self::join([Asset::CONDITION_LABELS[$loan->return_condition] ?? null, $loan->return_note]), tone: $loan->return_condition === 'good' ? 'success' : 'warning'),
        ];
    }

    /** @return list<?Step> */
    private static function trip(?VehicleAssignment $task): array
    {
        if (! $task) {
            return [];
        }

        return [
            self::step($task->created_at, 'Ditugaskan', $task->assigner?->name, self::join([$task->vehicle?->displayName(), $task->driver?->name])),
            $task->status === 'declined' ? self::step($task->updated_at, 'Ditolak pengemudi', $task->driver?->name, $task->decline_reason, 'danger') : null,
            self::step($task->actual_start_at, 'Berangkat', $task->driver?->name, $task->odometer_start === null ? null : 'Km awal '.Vehicle::km($task->odometer_start), 'warning'),
            self::step($task->actual_end_at, 'Kembali', $task->driver?->name, self::join([$task->odometer_end === null ? null : 'Km akhir '.Vehicle::km($task->odometer_end), $task->return_notes]), $task->return_condition === 'needs_repair' ? 'warning' : 'success'),
        ];
    }

    /** @return list<?Step> */
    private static function travel(OfficialTravelRequest $travel): array
    {
        return [
            self::step($travel->verified_at, 'Biaya dihitung, diteruskan ke Kabag', $travel->verifier?->name),
            self::step($travel->cash?->paid_on, 'Uang muka dibayar', dateOnly: true),
            self::step($travel->reported_at, 'LPJ dikirim', $travel->requester?->name, $travel->report_notes),
            self::step($travel->cash?->settled_on, 'LPJ selesai diperiksa', tone: 'success', dateOnly: true),
        ];
    }

    /** @return list<?Step> */
    private static function outgoing(OutgoingLetter $letter): array
    {
        $isReturned = $letter->status === 'returned';

        return [
            self::step($letter->created_at, 'Konsep dibuat', $letter->createdBy?->name),
            self::step($letter->submitted_at, 'Diajukan ke Kepala Bagian', $letter->createdBy?->name),
            self::step($letter->reviewed_at, $isReturned ? 'Dikembalikan untuk diperbaiki' : 'Disetujui', $letter->reviewedBy?->name, $letter->review_note, $isReturned ? 'warning' : 'success'),
            self::step($letter->sent_at, 'Surat dikirim', note: $letter->official_letter_number ? 'Nomor '.$letter->official_letter_number : null, tone: 'success', dateOnly: true),
        ];
    }

    /** @return list<?Step> */
    private static function incoming(IncomingLetter $letter): array
    {
        return [
            self::step($letter->created_at, 'Surat diregistrasi', $letter->registeredBy?->name),
            self::step($letter->forwarded_at, 'Diteruskan ke '.($letter->directedTo?->name ?? 'Kepala Bagian')),
            ...self::dispositions($letter->dispositions),
            self::step($letter->completed_at, 'Semua disposisi selesai', tone: 'success'),
        ];
    }

    /**
     * Disposisi lanjutan ke bawahan menjadi cabang dari disposisi induknya.
     *
     * @param  Collection<int, LetterDisposition>  $dispositions
     * @return list<?Step>
     */
    private static function dispositions(Collection $dispositions): array
    {
        $parents = $dispositions->pluck('parent_disposition_id', 'id');

        return $dispositions->sortBy('id')->map(function (LetterDisposition $disposition) use ($parents): ?array {
            $depth = 0;
            for ($id = $disposition->parent_disposition_id; $id && $depth < 4; $id = $parents[$id] ?? null) {
                $depth++;
            }
            $due = $disposition->due_at ? ($disposition->isOverdue() ? 'Lewat tenggat ' : 'Tenggat ').$disposition->due_at->format('d-m-Y') : null;

            return self::step($disposition->created_at, ($disposition->fromUser?->name ?? '-').' → '.($disposition->toUser?->name ?? '-'), $due, $disposition->instruction, $disposition->statusTone(), $depth, ['badge-'.$disposition->statusTone(), $disposition->statusLabel()]);
        })->values()->all();
    }

    /** @return list<?Step> */
    private static function archive(ArchiveRecord $record): array
    {
        $isDestroyed = $record->archive_status === 'destroyed';

        return [
            self::step($record->created_at, 'Didaftarkan sebagai arsip', $record->registeredBy?->name),
            self::step($record->disposed_at, $isDestroyed ? 'Dimusnahkan' : 'Disimpan permanen', $record->disposedBy?->name, $record->disposal_reference ? 'Berita acara '.$record->disposal_reference : null, $isDestroyed ? 'danger' : 'success'),
        ];
    }

    /** @param  list<?string>  $parts */
    private static function join(array $parts): ?string
    {
        return implode(' · ', array_filter($parts)) ?: null;
    }
}
