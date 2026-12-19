<?php

namespace App\Support;

use App\Models\Event;

/** Susunan acara minimal sesuai jenis kegiatan. Durasinya perkiraan dan bisa diubah admin protokol. */
class EventRundown
{
    /**
     * Upacara bendera: PP 39/2018 Pasal 23 ayat (1). Acara lain: UU 9/2010 Pasal 28.
     * Urutan kunjungan tamu dinas mengacu pada Perbup Magelang 39/2015 Pasal 11.
     * Menit 0 berarti acara pokok yang mengisi sisa waktu.
     *
     * @var array<string, list<array{string, int}>>
     */
    private const TEMPLATES = [
        'upacara' => [['Pengibaran Bendera Negara diiringi lagu Indonesia Raya', 5], ['Mengheningkan cipta', 3], ['Pembacaan naskah Pancasila', 2],
            ['Pembacaan Pembukaan UUD 1945', 5], ['Amanat inspektur upacara', 0], ['Pembacaan doa', 5]],
        'kunjungan' => [['Pembukaan', 5], ['Sambutan pimpinan tamu', 10], ['Sambutan penerimaan', 10], ['Tukar-menukar cinderamata', 5], ['Diskusi', 0], ['Penutup', 5]],
        'default' => [['Lagu Kebangsaan Indonesia Raya', 5], ['Pembukaan', 10], ['Acara pokok', 0], ['Penutup', 5]],
    ];

    public static function fill(Event $event): void
    {
        $items = self::TEMPLATES[$event->event_type] ?? self::TEMPLATES['default'];
        $total = (int) $event->starts_at->diffInMinutes($event->ends_at);
        $fixed = array_sum(array_column($items, 1));
        $time = $event->starts_at->copy();

        foreach ($items as $index => [$title, $minutes]) {
            // Acara yang terlalu singkat dibagi rata.
            $length = $total <= $fixed ? intdiv($total, count($items)) : ($minutes ?: $total - $fixed);
            $end = $index === array_key_last($items) ? $event->ends_at->copy() : $time->copy()->addMinutes($length);
            $event->agendas()->create(['sequence_number' => $index + 1, 'agenda_title' => $title, 'starts_at' => $time, 'ends_at' => $end]);
            $time = $end->copy();
        }
    }
}
