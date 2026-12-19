<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventGuest extends Model
{
    /** Urutan tata tempat acara resmi di kabupaten/kota, UU 9/2010 Pasal 11 ayat (1) huruf a sampai m dan ayat (2). */
    const SEATING_RANKS = [
        0 => 'Pejabat negara, pusat, atau provinsi',
        1 => 'Bupati',
        2 => 'Wakil bupati',
        3 => 'Mantan bupati dan wakil bupati',
        4 => 'Ketua DPRD',
        5 => 'Wakil ketua DPRD',
        6 => 'Sekda, pimpinan TNI/Polri, pengadilan, kejaksaan',
        7 => 'Pimpinan partai politik yang punya wakil di DPRD',
        8 => 'Anggota DPRD',
        9 => 'Pemuka agama, adat, dan tokoh masyarakat',
        10 => 'Asisten sekda, kepala badan/dinas, pejabat eselon II, ketua KPU',
        11 => 'Kepala instansi vertikal, danramil, kapolsek',
        12 => 'Kepala bagian, camat, pejabat eselon III',
        13 => 'Lurah, kepala desa, pejabat eselon IV',
        14 => 'Undangan lain',
    ];

    const ATTENDANCE_LABELS = ['invited' => 'Diundang', 'confirmed' => 'Hadir', 'absent' => 'Tidak hadir'];

    protected $fillable = ['event_id', 'name', 'position', 'seating_rank', 'attendance'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
