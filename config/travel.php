<?php

/*
| Tarif perjalanan dinas Kabupaten Probolinggo: Perbup 21/2025 yang diubah Perbup 26/2025, Lampiran I angka II.
| Alur dan bentuk naskah: Perbup 61/2023. Ganti isi berkas ini bila peraturannya berubah.
*/
return [

    'standard_source' => 'Perbup Probolinggo 21/2025 jo. 26/2025',

    'office' => 'Bagian Umum Sekretariat Daerah Kabupaten Probolinggo',

    /* Kode pada nomor surat tugas: 090/[urut]/[kode]/[tahun]. Sesuaikan dengan kode bagian. */
    'office_code' => '426',

    'home_province' => 'Jawa Timur',

    /* Bantuan transport lokal per orang per hari di dalam kabupaten, hanya bila tidak memakai kendaraan dinas. */
    'local_transport' => 75000,

    /* Bagian tarif hotel yang dibayar lumpsum bila tidak menginap di hotel. */
    'no_hotel_share' => 0.3,

    /* kode => [nama, uang harian di Jawa Timur, kolom tarif hotel, representasi luar daerah, representasi dalam daerah, berhak transport lokal] */
    'tiers' => [
        'kdh' => ['Bupati / Wakil Bupati', 410000, 0, 250000, 125000, false],
        'eselon_2a' => ['Eselon II.a', 410000, 1, 150000, 75000, false],
        'eselon_2b' => ['Eselon II.b', 400000, 1, 150000, 75000, false],
        'eselon_3a' => ['Eselon III.a', 350000, 2, 0, 0, false],
        'eselon_3b' => ['Eselon III.b / JF setara', 325000, 2, 0, 0, false],
        'eselon_4a' => ['Eselon IV.a / JF setara', 300000, 3, 0, 0, false],
        'eselon_4b' => ['Eselon IV.b', 275000, 3, 0, 0, false],
        'gol_4' => ['PNS Golongan IV', 260000, 2, 0, 0, false],
        'gol_3' => ['PNS Golongan III', 250000, 3, 0, 0, false],
        'gol_12' => ['PNS Golongan I / II', 225000, 3, 0, 0, false],
        'pppk_10' => ['PPPK Golongan X - XI', 250000, 3, 0, 0, true],
        'pppk_7' => ['PPPK Golongan VII - IX / paruh waktu', 225000, 3, 0, 0, true],
        'lain' => ['Pihak lain', 200000, 3, 0, 0, true],
    ],

    /*
    | provinsi => [uang harian, uang harian diklat, tarif hotel per malam]
    | Kolom hotel: kepala daerah, eselon II, eselon III / golongan IV, eselon IV / golongan I - III.
    */
    'provinces' => [
        'Aceh' => [360000, 110000, [4420000, 3526000, 1533000, 770000]],
        'Sumatera Utara' => [370000, 110000, [4960000, 2195000, 1100000, 699000]],
        'Riau' => [370000, 110000, [3820000, 3119000, 1650000, 852000]],
        'Kepulauan Riau' => [370000, 110000, [5344000, 2318000, 1297000, 792000]],
        'Jambi' => [370000, 110000, [5000000, 4102000, 1225000, 580000]],
        'Sumatera Barat' => [380000, 110000, [5236000, 3332000, 1353000, 701000]],
        'Sumatera Selatan' => [380000, 110000, [5850000, 3083000, 1955000, 861000]],
        'Lampung' => [380000, 110000, [4491000, 2488000, 1425000, 580000]],
        'Bengkulu' => [380000, 110000, [2140000, 1628000, 1546000, 692000]],
        'Bangka Belitung' => [410000, 120000, [3827000, 2838000, 1957000, 649000]],
        'Banten' => [370000, 110000, [5725000, 2373000, 1204000, 724000]],
        'Jawa Barat' => [430000, 130000, [5381000, 2755000, 1201000, 686000]],
        'DKI Jakarta' => [530000, 160000, [8720000, 2063000, 992000, 730000]],
        'Jawa Tengah' => [370000, 110000, [5303000, 1850000, 1201000, 750000]],
        'DI Yogyakarta' => [420000, 130000, [5017000, 2695000, 1384000, 845000]],
        'Jawa Timur' => [410000, 120000, [4449000, 2007000, 1153000, 814000]],
        'Bali' => [480000, 140000, [6848000, 2433000, 1685000, 1138000]],
        'Nusa Tenggara Barat' => [440000, 130000, [3500000, 2648000, 1418000, 907000]],
        'Nusa Tenggara Timur' => [430000, 130000, [3750000, 2133000, 1355000, 688000]],
        'Kalimantan Barat' => [380000, 110000, [2654000, 1923000, 1125000, 538000]],
        'Kalimantan Tengah' => [360000, 110000, [4901000, 3391000, 1160000, 659000]],
        'Kalimantan Selatan' => [380000, 110000, [4797000, 3316000, 1500000, 540000]],
        'Kalimantan Timur' => [430000, 130000, [4000000, 2188000, 1507000, 804000]],
        'Kalimantan Utara' => [430000, 130000, [4000000, 2735000, 1507000, 904000]],
        'Sulawesi Utara' => [370000, 110000, [4919000, 2290000, 1207000, 978000]],
        'Gorontalo' => [370000, 110000, [4168000, 3107000, 1606000, 955000]],
        'Sulawesi Barat' => [410000, 120000, [4076000, 3098000, 1344000, 704000]],
        'Sulawesi Selatan' => [430000, 130000, [4820000, 1938000, 1423000, 745000]],
        'Sulawesi Tengah' => [370000, 110000, [2309000, 2027000, 1679000, 951000]],
        'Sulawesi Tenggara' => [380000, 110000, [3088800, 2574000, 1297000, 786000]],
        'Maluku' => [380000, 110000, [3467000, 3240000, 1059000, 667000]],
        'Maluku Utara' => [430000, 130000, [4611600, 3843000, 1160000, 605000]],
        'Papua' => [580000, 170000, [3859000, 3318000, 2521000, 1038000]],
        'Papua Barat' => [480000, 140000, [3872000, 3341000, 2056000, 718000]],
        'Papua Barat Daya' => [480000, 140000, [3872000, 3341000, 2056000, 967000]],
        'Papua Tengah' => [580000, 170000, [3859000, 3318000, 2521000, 1038000]],
        'Papua Selatan' => [580000, 170000, [5673000, 4877000, 3706000, 1526000]],
        'Papua Pegunungan' => [580000, 170000, [5711000, 4911000, 3731000, 1536000]],
    ],

];
