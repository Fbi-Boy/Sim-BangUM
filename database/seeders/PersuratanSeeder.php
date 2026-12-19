<?php

namespace Database\Seeders;

use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterDispositionUpdate;
use App\Models\OutgoingLetter;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

/**
 * Menu Persuratan: lampiran PDF untuk surat masuk dan keluar, serta contoh disposisi yang jarang terjadi (diterima, dikembalikan, dibatalkan).
 * Surat hariannya dibuat DailyActivitySeeder, jadi jalankan setelahnya.
 */
class PersuratanSeeder extends Seeder
{
    use SeedsDemoData;

    /** [perihal, pengirim, status disposisi, catatan]. */
    private const CASES = [
        ['Permintaan data aset kendaraan', 'Inspektorat Daerah', 'accepted', 'Siap, data sedang dikumpulkan.'],
        ['Permohonan data pegawai magang', 'Dinas Pendidikan', 'accepted', 'Diterima, dikerjakan minggu ini.'],
        ['Konfirmasi peserta bimbingan teknis', 'Badan Kepegawaian Daerah', 'returned', 'Lengkapi nama peserta dan nomor telepon.'],
        ['Usulan perbaikan gedung kecamatan', 'Kecamatan Kraksaan', 'returned', 'Lampirkan foto kondisi terbaru.'],
        ['Laporan penggunaan aula', 'Sekretariat DPRD', 'submitted', 'Rekap pemakaian aula sudah selesai.'],
        ['Undangan rapat yang dijadwalkan ulang', 'Dinas Kesehatan', 'cancelled', 'Dibatalkan: rapat diundur oleh pengirim.'],
    ];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        foreach (self::CASES as $i => $case) {
            $this->disposition($i, ...$case);
        }
        foreach (IncomingLetter::with('registeredBy')->latest('id')->limit(40)->get() as $letter) {
            $this->attachPdf($letter, $letter->registeredBy, 'Surat '.$letter->subject, ['Nomor surat: '.($letter->external_letter_number ?? '-'), 'Pengirim: '.$letter->sender_name, 'Perihal: '.$letter->subject]);
        }
        foreach (OutgoingLetter::latest('id')->limit(30)->get() as $i => $letter) {
            $this->attachPdf($letter, $this->person('admin_persuratan', $i), 'Surat '.$letter->subject, ['Nomor surat: '.($letter->official_letter_number ?? 'belum ada'), 'Tujuan: '.($letter->recipient_name ?? '-'), 'Perihal: '.$letter->subject]);
        }
        $this->command?->info('Persuratan: '.IncomingLetter::count().' surat masuk, '.OutgoingLetter::count().' surat keluar, '.LetterDisposition::count().' disposisi.');
    }

    private function disposition(int $i, string $subject, string $sender, string $status, string $note): void
    {
        $at = now()->subDays(4 + $i)->setTime(9, 10 + $i);
        $head = $this->person('kepala_bagian', $i);
        $clerk = $this->person('admin_persuratan', $i);
        $staff = $this->person('pegawai', $i);
        $letter = $this->createOnce(IncomingLetter::class, ['external_letter_number' => sprintf('DEMO/CONTOH/%02d', $i + 1)], [
            'register_year' => $at->year, 'agenda_sequence' => (int) IncomingLetter::where('register_year', $at->year)->max('agenda_sequence') + 1, 'letter_date' => $at->copy()->subDay()->toDateString(), 'received_at' => $at,
            'sender_name' => $sender, 'sender_organization' => 'Pemerintah Kabupaten Probolinggo', 'subject' => $subject, 'summary' => $subject.'.', 'urgency' => $i % 2 ? 'urgent' : 'normal', 'registered_by_user_id' => $clerk->id,
            'directed_to_user_id' => $head->id, 'forwarded_at' => $at->copy()->addMinutes(30), 'status' => $status === 'cancelled' ? 'awaiting_direction' : 'in_process',
        ], $at);
        if (! $letter) {
            return;
        }
        $isReviewed = $status === 'returned';
        $disposition = $this->createAt(LetterDisposition::class, [
            'incoming_letter_id' => $letter->id, 'from_user_id' => $head->id, 'to_user_id' => $staff->id, 'instruction' => 'Tindak lanjuti dan laporkan hasilnya.', 'priority' => $i % 2 ? 'urgent' : 'normal', 'due_at' => now()->addDays(3 + $i)->setTime(16, 0),
            'status' => $status, 'submitted_at' => in_array($status, ['submitted', 'returned'], true) ? $at->copy()->addDays(2) : null, 'reviewed_at' => $isReviewed ? $at->copy()->addDays(3) : null, 'reviewed_by' => $isReviewed ? $head->id : null,
        ], $at->copy()->addHours(2));
        $this->createAt(LetterDispositionUpdate::class, [
            'letter_disposition_id' => $disposition->id, 'updated_by_user_id' => in_array($status, ['returned', 'cancelled'], true) ? $head->id : $staff->id, 'status' => $status, 'progress_note' => $note,
        ], $at->copy()->addDays(3));
    }
}
