@extends('layouts.app')
@php
    $returned = $task->status === 'returned';
    $title = $returned ? 'Berita Acara Penyerahan Kembali' : 'Surat Pernyataan Tanggung Jawab';
    $vehicle = $task->vehicle;
@endphp
@section('title', $title)

@section('content')
@include('admin.barang-daerah._print-style')
<style>
    .vl { max-width:820px; padding:36px 44px; font-size:14px; line-height:1.7; color:var(--text-main); }
    .vl h3 { text-align:center; font-size:16px; text-transform:uppercase; } .vl table { margin:12px 0; } .vl td { padding:2px 12px 2px 0; vertical-align:top; }
    .vl ol { margin:10px 0 10px 20px; } .vl-sign { display:flex; justify-content:space-between; gap:24px; margin-top:30px; text-align:center; } .vl-sign div { width:260px; } .vl-sign b { display:block; margin-top:64px; border-top:1px solid currentColor; padding-top:4px; }
    @media print { @page { size:A4 portrait; margin:18mm; } .vl { max-width:none; padding:0; border:0 !important; font-size:12px; } }
</style>
<x-page-head :title="$title" :desc="$vehicle->license_plate.' · '.$task->request->destination" :back="$back">
    <x-button onclick="window.print()">Cetak</x-button>
</x-page-head>
<div class="card vl">
    <h3>{{ $title }}<br>Kendaraan Dinas Operasional</h3>
    <p style="text-align:center;">Nomor: ..............................</p>
    <p>{{ $returned ? 'Pada tanggal '.$task->actual_end_at->format('d/m/Y').' pukul '.$task->actual_end_at->format('H:i').', penanggung jawab menyerahkan kembali' : 'Yang bertanda tangan di bawah ini, '.$task->driver->name.', selaku penanggung jawab, menerima' }} kendaraan dinas operasional berikut:</p>
    <table>
        @foreach([
            'Nomor polisi' => $vehicle->license_plate, 'Merek / model' => $vehicle->make.' '.$vehicle->model, 'Tahun perakitan' => $vehicle->manufacture_year, 'Kode barang' => $vehicle->item_code, 'Perlengkapan' => $vehicle->equipment,
            'Keperluan' => $task->request->purpose.', tujuan '.$task->request->destination, 'Jangka waktu' => $task->planned_start_at->format('d/m/Y H:i').' sampai '.$task->planned_end_at->format('d/m/Y H:i'),
        ] + ($returned ? ['Km awal / akhir' => \App\Models\Vehicle::km($task->odometer_start).' / '.\App\Models\Vehicle::km($task->odometer_end), 'Kondisi' => $task->return_condition === 'needs_repair' ? 'Perlu diperbaiki' : 'Baik', 'Catatan' => $task->return_notes] : []) as $label => $value)
            <tr><td style="width:150px;">{{ $label }}</td><td>:</td><td>{{ $value ?: '-' }}</td></tr>
        @endforeach
    </table>
    @if($returned)
        <p>Kendaraan beserta perlengkapannya telah diperiksa dan diterima kembali. Berita acara ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    @else
        <p>Dengan ini saya menyatakan:</p>
        <ol>
            <li>bertanggung jawab atas kendaraan tersebut dengan seluruh risiko yang melekat;</li>
            <li>mengembalikan kendaraan segera setelah jangka waktu penggunaan berakhir, dituangkan dalam berita acara penyerahan kembali;</li>
            <li>menyimpan kendaraan pada tempat yang ditentukan; dan</li>
            <li>bersedia dikenai sanksi sesuai peraturan perundang-undangan bila kendaraan hilang karena kesalahan, kelalaian, atau penyimpangan dari ketentuan.</li>
        </ol>
    @endif
    <div class="vl-sign">
        <div>Pengguna / Kuasa Pengguna Barang<b>NIP.</b></div>
        <div>Penanggung Jawab Kendaraan<b>{{ $task->driver->name }}</b></div>
    </div>
</div>
<p style="margin-top:12px; font-size:12px; color:var(--text-muted);" class="bm-no-print">Isi mengikuti Permendagri 19/2016 Pasal 307. Sesuaikan kop dan nomor surat dengan tata naskah dinas setempat.</p>
@endsection
