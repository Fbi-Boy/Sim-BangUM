<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/** Fungsi tiap role dan menu yang benar-benar bisa dibuka, dibaca dari pembatas akses route. */
class RoleCatalog
{
    public const DESCRIPTIONS = [
        'super_admin' => 'Mengelola akun, hak akses, dan jejak aktivitas. Bisa membuka semua modul.',
        'kepala_bagian' => 'Memutuskan pengajuan, uang, perjalanan dinas, dan surat. Mendisposisi surat ke bawahan.',
        'kasubbag' => 'Memutuskan pengajuan barang, kendaraan, ruangan, dan kegiatan. Meneruskan disposisi ke pegawai.',
        'pegawai' => 'Mengerjakan disposisi dan tugas kegiatan, serta mengajukan kebutuhan kerja.',
        'auditor' => 'Membaca laporan semua modul tanpa bisa mengubah data.',
        'pengemudi' => 'Menjalankan penugasan kendaraan dan mencatat BBM serta biaya perjalanan.',
        'pengurus_bmd' => 'Mencatat dan melaporkan barang milik daerah.',
        'admin_persuratan' => 'Mencatat surat masuk dan surat keluar serta memantau disposisi.',
        'admin_inventaris' => 'Mengelola aset, peminjaman, dan persediaan ATK.',
        'admin_kendaraan' => 'Mengelola kendaraan, penugasan pengemudi, dan memeriksa biaya kendaraan.',
        'admin_fasilitas' => 'Mengelola ruangan dan menyiapkan ruangan yang dibooking.',
        'admin_protokol' => 'Menyiapkan kegiatan, susunan acara, tamu, dan petugas.',
        'admin_perjalanan_dinas' => 'Memeriksa permohonan dan menghitung biaya perjalanan dinas.',
        'petugas_arsip' => 'Mengarsipkan surat dan mengelola masa simpan arsip.',
        'bendahara' => 'Membayar pengajuan yang sudah disetujui dan memeriksa pertanggungjawaban.',
    ];

    /** Awalan nama route => nama menu. */
    private const MODULES = [
        'super-admin.' => 'Administrasi', 'pejabat.approvals.' => 'Inbox Persetujuan', 'pejabat.dispositions.' => 'Disposisi Surat', 'pejabat.reviews.' => 'Review Hasil',
        'pejabat.outgoing-letters.' => 'Persetujuan Surat Keluar', 'dispositions.tracking' => 'Pantau Disposisi', 'admin.persuratan.' => 'Persuratan', 'admin.arsip.' => 'Arsip',
        'admin.inventaris.' => 'Inventaris', 'admin.barang-daerah.' => 'BMD', 'admin.kendaraan.' => 'Kendaraan', 'admin.keuangan.' => 'Keuangan', 'admin.fasilitas.' => 'Fasilitas',
        'admin.protokol.' => 'Protokol', 'admin.perjalanan-dinas.' => 'Perjalanan Dinas', 'pengemudi.' => 'Tugas Pengemudi', 'auditor.' => 'Laporan Auditor',
    ];

    public static function isKnown(string $code): bool
    {
        return isset(self::DESCRIPTIONS[$code]);
    }

    /** @return array<string, list<string>> kode role => nama menu */
    public static function modules(): array
    {
        $modules = [];
        foreach (Route::getRoutes() as $route) {
            $label = collect(self::MODULES)->first(fn ($label, $prefix) => str_starts_with((string) $route->getName(), $prefix));
            foreach ($label ? $route->gatherMiddleware() : [] as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'role:')) {
                    foreach (explode(',', substr($middleware, 5)) as $code) {
                        $modules[$code][$label] = $label;
                    }
                }
            }
        }

        return array_map('array_values', $modules);
    }

    /**
     * Role yang tidak boleh dipegang satu orang: pemeriksa harus bebas dari pekerjaan yang diperiksa,
     * dan yang menyetujui uang tidak boleh sekaligus membayarkannya.
     *
     * @param  list<string>  $codes
     */
    public static function conflict(array $codes): ?string
    {
        if (in_array('auditor', $codes, true) && count($codes) > 1) {
            return 'Auditor tidak boleh merangkap role lain supaya pemeriksaannya independen.';
        }
        if (in_array('bendahara', $codes, true) && array_intersect(['kepala_bagian', 'kasubbag'], $codes)) {
            return 'Bendahara tidak boleh merangkap pejabat yang menyetujui pengajuan.';
        }

        return null;
    }
}
