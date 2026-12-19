@extends('layouts.app')
@section('title', 'Laporan Insiden Siber')

@section('content')
@php use App\Models\SecurityThreat; @endphp
@include('admin.barang-daerah._print-style')
<style>
    .ir { max-width:800px; margin:0 auto; padding:34px 40px; font-size:13.5px; line-height:1.65; color:var(--text-main); }
    .ir-head { padding-bottom:10px; margin-bottom:18px; border-bottom:3px double currentColor; text-align:center; font-weight:700; text-transform:uppercase; }
    .ir h3 { margin:18px 0 6px; font-size:14px; font-weight:700; } .ir dl { margin:0; } .ir dl div { display:grid; grid-template-columns:170px 1fr; gap:12px; margin-bottom:4px; } .ir dd { margin:0; overflow-wrap:anywhere; } .ir p { margin:0; white-space:pre-line; }
    .ir-sign { width:260px; margin:34px 0 0 auto; text-align:center; } .ir-sign b { display:block; margin-top:64px; text-decoration:underline; }
    @media print { @page { size:A4 portrait; margin:16mm; } .ir { max-width:none; padding:0; border:0 !important; } }
</style>
<x-page-head title="Laporan Insiden Siber" desc="Untuk disampaikan ke tim tanggap insiden siber (CSIRT)." :back="route('super-admin.security.show', $threat)" back-label="Kembali ke Detail Kejadian">
    <x-button onclick="window.print()">Cetak</x-button>
</x-page-head>
<div class="table-card ir">
    <div class="ir-head">Pemerintah Kabupaten Probolinggo<br>{{ config('travel.office') }}<br>Laporan Insiden Siber</div>
    @foreach([
        'Kontak pelapor' => ['Nama' => $threat->handler?->name, 'Jabatan' => $threat->handler?->position ?? '-', 'Email' => $threat->handler?->email],
        'Deskripsi insiden' => ['Sistem' => config('app.name'), 'Jenis' => $threat->label(), 'Tingkat risiko' => SecurityThreat::SEVERITIES[$threat->severity], 'Alamat IP asal' => $threat->ip_address ?? '-', 'Halaman dituju' => $threat->target, 'Yang terdeteksi' => $threat->evidence ?? '-'],
        'Kronologi' => ['Pertama terdeteksi' => $threat->first_seen_at->format('d-m-Y H:i:s').' WIB', 'Terakhir terdeteksi' => $threat->last_seen_at->format('d-m-Y H:i:s').' WIB', 'Jumlah kejadian' => $threat->hits.' kali', 'Diperiksa' => $threat->handled_at->format('d-m-Y H:i').' WIB', 'Status' => SecurityThreat::STATUSES[$threat->status]],
    ] as $section => $rows)
        <h3>{{ $loop->iteration }}. {{ $section }}</h3><dl>@foreach($rows as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
    @endforeach
    <h3>4. Dampak serangan</h3><p>{{ $threat->impact }}</p>
    <h3>5. Tindakan yang sudah dilakukan</h3><p>{{ $threat->handling_note }}</p>
    <div class="ir-sign">Probolinggo, {{ now()->locale('id')->translatedFormat('j F Y') }}<br>Pelapor<b>{{ $threat->handler?->name }}</b>@if($threat->handler?->employee_number)NIP. {{ $threat->handler->employee_number }}@endif</div>
</div>
@endsection
