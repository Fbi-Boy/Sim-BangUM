<?php

namespace App\Support;

use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Ringkasan disposisi milik seorang user untuk dashboard. */
class DispositionSummary
{
    /** Hal yang menunggu tindakan user, terbaru dulu. */
    public static function pending(User $user): Collection
    {
        $items = LetterDisposition::with(['incomingLetter', 'fromUser'])->forUser($user->id)
            ->whereIn('status', LetterDisposition::WORKABLE_STATUSES)->get()
            ->map(fn ($d) => self::item($d->status === LetterDisposition::STATUS_RETURNED ? 'Hasil dikembalikan' : 'Disposisi untuk Anda',
                $d->incomingLetter, $d->fromUser?->name, $d->updated_at, $d->due_at, route('dispositions.show', $d), $d->isOverdue()));

        if ($user->hasAnyRole(DispositionHierarchy::DISPOSER_ROLES)) {
            $items = $items->concat(LetterDisposition::with(['incomingLetter', 'toUser'])->fromUser($user->id)->submitted()->get()
                ->map(fn ($d) => self::item('Hasil menunggu review', $d->incomingLetter, $d->toUser?->name, $d->submitted_at ?? $d->updated_at, $d->due_at, route('pejabat.reviews.show', $d), $d->isOverdue())));
        }
        if ($user->hasAnyRole(['super_admin', 'kepala_bagian'])) {
            $items = $items->concat(IncomingLetter::with('registeredBy')->awaitingDispositionBy($user)->get()
                ->map(fn ($l) => self::item('Surat menunggu disposisi', $l, $l->registeredBy?->name, $l->forwarded_at ?? $l->updated_at, null, route('pejabat.dispositions.letters.create', $l), false)));
        }

        return $items->sortByDesc('at')->values();
    }

    /** Bentuk data notifikasi yang dipakai skrip dashboard. */
    public static function notifications(Collection $pending): array
    {
        return $pending->take(5)->map(fn ($i) => [
            'k' => 'mail', 't' => $i['title'], 'd' => $i['subject'].' · '.$i['person'],
            's' => $i['at']->locale('id')->diffForHumans(), 'r' => false, 'u' => $i['url'],
        ])->all();
    }

    /** Data kartu, grafik, dan dokumen prioritas di dashboard pejabat. */
    public static function forPejabat(User $user, Collection $pending): array
    {
        $start = now()->startOfDay()->subDays(29);
        $perDay = LetterDisposition::where('created_at', '>=', $start)
            ->where(fn ($q) => $q->where('to_user_id', $user->id)->orWhere('from_user_id', $user->id))
            ->pluck('created_at')->countBy(fn ($date) => $date->toDateString());
        $daily = collect(range(0, 29))->map(fn ($i) => $perDay->get($start->copy()->addDays($i)->toDateString(), 0));

        return [
            'pending' => $pending->count(),
            'overdue' => $pending->where('overdue', true)->count(),
            'week' => $daily->take(-7)->sum(),
            'daily' => $daily->all(),
            'priority' => $pending->sortBy(fn ($i) => $i['due']?->timestamp ?? PHP_INT_MAX)->take(3)->map(fn ($i) => [
                'n' => Str::limit($i['subject'], 24), 'p' => 'Disposisi', 'c' => '#d946ef', 'i' => 'DS', 'jenis' => 'Surat Masuk',
                'dari' => $i['person'], 'tempo' => $i['due']?->format('d/m/Y') ?? 'Tanpa tenggat', 'ket' => $i['title'].': '.$i['subject'],
            ])->values()->all(),
        ];
    }

    private static function item(string $title, ?IncomingLetter $letter, ?string $person, $at, $due, string $url, bool $overdue): array
    {
        return ['title' => $title, 'subject' => $letter->subject ?? '-', 'person' => $person ?? '-', 'at' => $at, 'due' => $due, 'url' => $url, 'overdue' => $overdue];
    }
}
