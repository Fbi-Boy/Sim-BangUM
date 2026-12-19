<?php

namespace Database\Seeders;

use App\Models\ArchiveClassification;
use App\Models\ArchiveRecord;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

/**
 * Menu Arsip: klasifikasi dan arsip lama dengan semua status (aktif, habis masa aktif, permanen, dimusnahkan).
 * Arsip dari surat masuk dan keluar dibuat DailyActivitySeeder, yang membutuhkan klasifikasi dari sini.
 */
class ArsipSeeder extends Seeder
{
    use SeedsDemoData;

    /** kode => [nama, masa aktif (bulan), nasib akhir, keterangan, judul arsip lama]. */
    private const CLASSIFICATIONS = [
        '000.1' => ['Ketatausahaan', 24, 'destroyed', 'Surat rutin dan ketatausahaan kantor.', ['Buku agenda surat masuk', 'Buku ekspedisi surat', 'Daftar hadir apel pagi']],
        '000.2' => ['Perlengkapan', 60, 'destroyed', 'Pengadaan dan pemeliharaan barang.', ['Berita acara serah terima barang', 'Daftar kebutuhan barang', 'Kontrak pemeliharaan pendingin ruangan']],
        '000.5' => ['Kearsipan', 36, 'permanent', 'Pengelolaan dan penyusutan arsip.', ['Daftar arsip usul musnah', 'Berita acara penyerahan arsip', 'Daftar arsip vital']],
        '000.7' => ['Perencanaan', 60, 'permanent', 'Rencana kerja dan anggaran.', ['Rencana kerja tahunan', 'Dokumen pelaksanaan anggaran', 'Laporan kinerja tahunan']],
        '005.1' => ['Undangan', 12, 'destroyed', 'Undangan rapat dan acara.', ['Undangan rapat koordinasi triwulan', 'Undangan upacara hari jadi', 'Undangan sosialisasi peraturan']],
        '005.2' => ['Surat Tugas', 24, 'destroyed', 'Surat tugas dan surat perintah.', ['Surat tugas panitia kegiatan', 'Surat tugas pendampingan pemeriksaan', 'Surat tugas piket kantor']],
        '005.3' => ['Laporan', 60, 'permanent', 'Laporan kegiatan dan laporan berkala.', ['Laporan kegiatan bulanan', 'Laporan hasil rapat kerja', 'Laporan pelayanan umum']],
        '028.1' => ['Barang Milik Daerah', 120, 'permanent', 'Dokumen kepemilikan dan inventarisasi barang.', ['Berita acara inventarisasi barang', 'Salinan sertifikat tanah kantor', 'Kartu inventaris gedung']],
        '800.1' => ['Kepegawaian', 60, 'permanent', 'Dokumen pegawai.', ['Usulan kenaikan pangkat', 'Daftar urut kepangkatan', 'Rekap cuti pegawai']],
        '900.1' => ['Keuangan', 120, 'destroyed', 'Bukti belanja dan pertanggungjawaban.', ['Bukti pengeluaran kas', 'Laporan pertanggungjawaban bendahara', 'Rekap tagihan listrik dan air']],
    ];

    public function run(): void
    {
        if ($this->skipInProduction()) {
            return;
        }
        $n = 0;
        foreach (self::CLASSIFICATIONS as $code => [$name, $months, $final, $description, $titles]) {
            $classification = ArchiveClassification::firstOrCreate(['code' => $code], ['name' => $name, 'description' => $description, 'retention_active_months' => $months, 'final_disposition' => $final, 'is_active' => true]);
            foreach ([0, 1, 2, 3] as $stage) {
                $this->record($classification, $titles[$stage % 3], $stage, ++$n);
            }
        }
        $this->command?->info('Arsip: '.ArchiveClassification::count().' klasifikasi, '.ArchiveRecord::count().' arsip.');
    }

    /** Arsip tahap 0 dan 1 masih aktif, tahap 2 habis masa aktif, tahap 3 sudah disusutkan. */
    private function record(ArchiveClassification $classification, string $title, int $stage, int $n): void
    {
        $months = (int) ($classification->retention_active_months ?? 60);
        $date = today()->subMonthsNoOverflow([2, intdiv($months, 2), $months + 2, $months + 14][$stage])->subDays($n % 20);
        $archivist = $this->person('petugas_arsip', $n);
        $record = $this->createOnce(ArchiveRecord::class, ['archive_code' => sprintf('ARS-DEMO-%03d', $n)], [
            'archive_classification_id' => $classification->id, 'title' => $title.' tahun '.$date->year, 'description' => 'Berkas fisik tersimpan lengkap. Data contoh DEMO.', 'record_date' => $date->toDateString(),
            'archive_status' => 'active', 'physical_location' => 'Rak '.chr(65 + $n % 6).', Boks '.(1 + $n % 15), 'registered_by_user_id' => $archivist->id,
        ], $date->copy()->addDays(6)->setTime(9, $n % 60));
        if (! $record) {
            return;
        }
        $record->refreshRetention();
        if ($stage === 3) {
            $record->fill([
                'archive_status' => $classification->final_disposition ?? 'permanent', 'disposal_reference' => sprintf('BA-ARSIP/DEMO/%03d/%d', $n, today()->year),
                'disposed_at' => now()->subDays(5 + $n)->setTime(10, 0), 'disposed_by_user_id' => $archivist->id,
            ]);
        }
        $record->save();
        if ($stage < 2) {
            $this->attachPdf($record, $archivist, $record->title, ['Kode arsip: '.$record->archive_code, 'Klasifikasi: '.$classification->code.' '.$classification->name, 'Lokasi: '.$record->physical_location]);
        }
    }
}
