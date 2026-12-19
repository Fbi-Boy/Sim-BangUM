<?php

return [

    /*
    | Kode lokasi Pengguna/Kuasa Pengguna Barang (24 digit, ditetapkan pemda).
    | Menjadi awalan NIBAR. Isi sebelum data BMD resmi dicatat, karena NIBAR yang sudah terbit tidak berubah.
    */
    'location_code' => env('BMD_LOCATION_CODE', ''),

    'unit_name' => env('BMD_UNIT_NAME', 'Bagian Umum'),

];
