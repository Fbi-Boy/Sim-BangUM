<?php

namespace App\Support;

use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterDispositionUpdate;
use Illuminate\Support\Facades\DB;

/** Perpindahan status disposisi yang ikut mengubah disposisi induk atau suratnya. */
class DispositionProgress
{
    /** Batalkan disposisi beserta semua turunannya yang belum selesai. */
    public static function cancel(LetterDisposition $disposition, int $actorId, string $reason): void
    {
        DB::transaction(function () use ($disposition, $actorId, $reason) {
            self::cancelTree($disposition, $actorId, $reason);
            self::afterClosed($disposition, $actorId);
        });
    }

    /** Panggil setelah disposisi disetujui/dibatalkan. Mengembalikan pesan bila induk atau surat ikut berubah. */
    public static function afterClosed(LetterDisposition $disposition, int $actorId): ?string
    {
        $parent = $disposition->parent;
        if ($parent) {
            if ($parent->status !== LetterDisposition::STATUS_DELEGATED || $parent->hasOpenChildren()) {
                return null;
            }
            if ($parent->allChildrenApproved()) {
                $parent->update(['status' => LetterDisposition::STATUS_SUBMITTED, 'submitted_at' => now()]);
                self::log($parent, $actorId, LetterDisposition::STATUS_SUBMITTED, 'Semua tindak lanjut bawahan selesai. Menunggu review atasan.');

                return 'Semua tindak lanjut selesai dan diteruskan ke atasan untuk direview.';
            }
            $parent->update(['status' => LetterDisposition::STATUS_IN_PROGRESS]);
            self::log($parent, $actorId, LetterDisposition::STATUS_IN_PROGRESS, 'Semua disposisi ke bawahan dibatalkan. Tugas kembali ke penerima.');

            return null;
        }

        $letter = $disposition->incomingLetter;
        if ($letter?->allTopDispositionsApproved()) {
            $letter->update(['status' => IncomingLetter::STATUS_COMPLETED, 'completed_at' => now()]);
            ActivityLogger::log('letter.incoming.completed', $letter, 'Seluruh disposisi selesai.');

            return 'Surat dinyatakan selesai.';
        }
        if ($letter?->status === IncomingLetter::STATUS_IN_PROCESS
            && ! $letter->topDispositions()->where('status', '!=', LetterDisposition::STATUS_CANCELLED)->exists()) {
            $letter->update(['status' => IncomingLetter::STATUS_AWAITING_DIRECTION]);
        }

        return null;
    }

    public static function log(LetterDisposition $disposition, int $actorId, string $status, string $note): void
    {
        LetterDispositionUpdate::create([
            'letter_disposition_id' => $disposition->id,
            'updated_by_user_id' => $actorId,
            'status' => $status,
            'progress_note' => $note,
        ]);
    }

    private static function cancelTree(LetterDisposition $disposition, int $actorId, string $reason): void
    {
        foreach ($disposition->children as $child) {
            if (! $child->isClosed()) {
                self::cancelTree($child, $actorId, $reason);
            }
        }
        $disposition->update(['status' => LetterDisposition::STATUS_CANCELLED]);
        self::log($disposition, $actorId, LetterDisposition::STATUS_CANCELLED, 'Dibatalkan: '.$reason);
        ActivityLogger::log('letter.disposition.cancelled', $disposition, 'Disposisi dibatalkan: '.$reason);
    }
}
