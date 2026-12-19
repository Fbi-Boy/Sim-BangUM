<?php

/*
| Standar Harga Satuan Kabupaten Probolinggo: Perbup 21/2025 yang diubah Perbup 26/2025.
| Pemeliharaan: Tabel 2.7 sampai 2.9. Jatah BBM per bulan: Tabel 3.7. Jarak per liter: Tabel 3.6.
| Ganti isi berkas ini bila peraturannya berubah.
*/
return [

    'standard_source' => 'Perbup Probolinggo 21/2025 jo. 26/2025',

    'km_per_liter' => 7,

    /* nama kelas => [pagu pemeliharaan setahun (Rp), jatah BBM sebulan (liter)] */
    'classes' => [
        'Roda 4 operasional / pelayanan umum' => [10000000, 200],
        'Operasional pejabat setingkat eselon III' => [12000000, 100],
        'Jabatan eselon III (kepala PD, camat)' => [20000000, 120],
        'Staf ahli dan asisten sekretaris daerah' => [22500000, 175],
        'Jabatan eselon II (kepala PD)' => [22500000, 200],
        'Sekretaris daerah' => [37000000, 250],
        'Wakil bupati / wakil ketua DPRD' => [38000000, 400],
        'Bupati / ketua DPRD' => [39000000, 500],
        'Bus pemerintah daerah' => [21000000, 350],
        'Roda 2' => [1000000, 30],
    ],

];
