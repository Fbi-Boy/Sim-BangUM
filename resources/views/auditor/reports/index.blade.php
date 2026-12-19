@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
<x-page-hero title="Laporan" desc="Pilih laporan yang ingin diperiksa." icons="file,chart,shield" />
<div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(240px, 1fr)); gap:16px;">
    @foreach([
        'correspondence' => ['Persuratan', 'Surat masuk dan keluar'],
        'loans' => ['Peminjaman Aset', 'Riwayat peminjaman'],
        'stock' => ['Permintaan ATK', 'Riwayat permintaan'],
        'vehicles' => ['Kendaraan', 'Permohonan kendaraan'],
        'bookings' => ['Booking Ruangan', 'Riwayat booking'],
        'travel' => ['Perjalanan Dinas', 'Riwayat perjalanan'],
    ] as $report => [$label, $description])
        <a href="{{ route('auditor.reports.'.$report) }}" class="card" style="margin:0; text-decoration:none;"><span class="cell-title" style="display:block;">{{ $label }}</span><span class="cell-sub">{{ $description }}</span></a>
    @endforeach
</div>
@endsection
