@extends('layouts.app')
@section('title', 'Surat Tugas')

@section('content')
@php
    use App\Support\TravelCost;
    $date = fn ($value) => $value->copy()->locale('id')->translatedFormat('j F Y');
    $rp = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $leader = $travel->participants->firstWhere('participant_role', 'leader') ?? $travel->participants->first();
    $followers = $travel->participants->reject(fn ($person) => $person->is($leader));
    $total = $travel->total();
    $words = extension_loaded('intl') ? ucfirst((new NumberFormatter('id', NumberFormatter::SPELLOUT))->format($total)).' rupiah' : '........................';
    $office = config('travel.office');
@endphp
@include('admin.barang-daerah._print-style')
<style>
    .sp { max-width:800px; margin:0 auto 20px; padding:34px 40px; font-size:13.5px; line-height:1.6; color:var(--text-main); }
    .sp-head { text-align:center; border-bottom:3px double currentColor; padding-bottom:10px; margin-bottom:18px; font-weight:700; text-transform:uppercase; }
    .sp-title { text-align:center; margin-bottom:18px; } .sp-title b { text-decoration:underline; }
    .sp-row { display:grid; grid-template-columns:120px 12px 1fr; margin-bottom:8px; } .sp-row > * { min-width:0; }
    .sp table { width:100%; border-collapse:collapse; margin:10px 0; } .sp td, .sp th { border:1px solid currentColor; padding:6px 9px; vertical-align:top; text-align:left; }
    .sp .plain td { border:0; padding:1px 8px 1px 0; } .sp-sign { width:290px; margin:26px 0 0 auto; text-align:center; } .sp-sign span { display:block; margin-top:64px; font-weight:700; text-decoration:underline; }
    .sp-signs { display:flex; justify-content:space-between; gap:20px; } .sp-signs .sp-sign { margin-left:0; width:230px; }
    @media print { @page { size:A4 portrait; margin:15mm; } .sp { max-width:none; margin:0; padding:0; font-size:11.5px; border:0 !important; break-after:page; } .sp:last-child { break-after:auto; } }
</style>
<x-page-head title="Surat Tugas" :desc="$travel->needsTravelOrder() ? 'Berisi surat tugas, SPD, dan kuitansi rincian biaya.' : 'Berisi surat tugas dan form kehadiran.'" :back="url()->previous(route('dashboard'))"><x-button onclick="window.print()">Cetak</x-button></x-page-head>

<div class="table-card sp">
    <div class="sp-head">Pemerintah Kabupaten Probolinggo<br>{{ $office }}</div>
    <div class="sp-title"><b>SURAT PERINTAH TUGAS</b><br>Nomor: {{ $travel->assignment_number }}</div>
    <div class="sp-row"><span>Dasar</span><span>:</span><span>{{ $travel->basis }}</span></div>
    <div class="sp-row"><span>Kepada</span><span>:</span><div>@foreach($travel->participants as $person)<table class="plain" style="margin:0 0 8px;"><tr><td style="width:24px;">{{ $loop->iteration }}.</td><td style="width:110px;">Nama</td><td>: {{ $person->participant_name }}</td></tr><tr><td></td><td>NIP</td><td>: {{ $person->employee_number ?? '-' }}</td></tr><tr><td></td><td>Pangkat/Gol</td><td>: {{ $person->tierLabel() }}</td></tr><tr><td></td><td>Jabatan</td><td>: {{ $person->position }}</td></tr></table>@endforeach</div></div>
    <div class="sp-row"><span>Untuk</span><span>:</span><span>{{ $travel->purpose }}, di {{ $travel->place() }}, pada {{ $date($travel->departure_at) }}{{ $travel->days() > 1 ? ' sampai dengan '.$date($travel->return_at) : ' pukul '.$travel->departure_at->format('H.i').' sampai '.$travel->return_at->format('H.i').' WIB' }}.</span></div>
    <div class="sp-sign">Probolinggo, {{ $date($travel->approved_at) }}<br>Kepala Bagian Umum<span>{{ $travel->approver->name }}</span>NIP. {{ $travel->approver->employee_number }}</div>
</div>

@if($travel->needsTravelOrder())
<div class="table-card sp">
    <div class="sp-head">Pemerintah Kabupaten Probolinggo<br>{{ $office }}</div>
    <div class="sp-title"><b>SURAT PERJALANAN DINAS (SPD)</b><br>Nomor: {{ $travel->assignment_number }}</div>
    <table>
        @foreach([
            'Kuasa Pengguna Anggaran' => $travel->approver->name,
            'Nama/NIP pegawai yang melaksanakan perjalanan dinas' => $leader->participant_name.($leader->employee_number ? ' / '.$leader->employee_number : ''),
            'Jabatan dan tingkat biaya perjalanan dinas' => $leader->position.' / '.$leader->tierLabel(),
            'Maksud perjalanan dinas' => $travel->purpose,
            'Alat angkut yang dipergunakan' => $travel->transportLabel(),
            'Tempat berangkat dan tujuan' => 'Probolinggo ke '.$travel->place(),
            'Lama, tanggal berangkat, dan tanggal kembali' => $travel->days().' hari, '.$date($travel->departure_at).' sampai '.$date($travel->return_at),
            'Pengikut' => $followers->isEmpty() ? '-' : $followers->pluck('participant_name')->join(', '),
            'Pembebanan anggaran' => $office.', kode rekening ..............................',
            'Keterangan lain-lain' => '-',
        ] as $label => $value)<tr><td style="width:34px;">{{ $loop->iteration }}</td><td style="width:42%;">{{ $label }}</td><td>{{ $value }}</td></tr>@endforeach
    </table>
    <table>
        <tr><td style="width:50%; height:110px;">Berangkat dari: Probolinggo<br>Ke: {{ $travel->destination }}<br>Pada tanggal: {{ $date($travel->departure_at) }}</td><td>Tiba di: {{ $travel->destination }}<br>Pada tanggal:<br>Pejabat di tempat tujuan (nama, tanda tangan, cap)</td></tr>
        <tr><td style="height:110px;">Berangkat dari: {{ $travel->destination }}<br>Ke: Probolinggo<br>Pada tanggal:<br>Pejabat di tempat tujuan (nama, tanda tangan, cap)</td><td>Tiba kembali di: Probolinggo<br>Pada tanggal:<br>Telah diperiksa, perjalanan dilakukan atas perintahnya dan untuk kepentingan jabatan.</td></tr>
    </table>
    <div class="sp-sign">Probolinggo, {{ $date($travel->approved_at) }}<br>Kuasa Pengguna Anggaran<span>{{ $travel->approver->name }}</span>NIP. {{ $travel->approver->employee_number }}</div>
</div>
@else
<div class="table-card sp">
    <div class="sp-title"><b>FORM BUKTI KEHADIRAN</b><br>{{ $travel->assignment_number }}</div>
    <table><thead><tr><th>No</th><th>Pelaksana</th><th>Hari, tanggal</th><th>Nama pejabat yang mengesahkan</th><th>Jabatan</th><th>Tanda tangan</th></tr></thead><tbody>@foreach($travel->participants as $person)<tr style="height:46px;"><td>{{ $loop->iteration }}</td><td>{{ $person->participant_name }}</td><td>{{ $travel->departure_at->locale('id')->translatedFormat('l, j F Y') }}</td><td></td><td></td><td></td></tr>@endforeach</tbody></table>
</div>
@endif

@if($total > 0)
<div class="table-card sp">
    <div class="sp-head">Pemerintah Kabupaten Probolinggo<br>{{ $office }}</div>
    <div class="sp-title"><b>KUITANSI</b><br>No. {{ $travel->cash?->request_number ?? '....................' }} · Tahun Anggaran {{ $travel->departure_at->year }}</div>
    <div class="sp-row"><span>Sudah terima dari</span><span>:</span><span>Bendahara Pengeluaran</span></div>
    <div class="sp-row"><span>Sebesar</span><span>:</span><b>{{ $rp($total) }}</b></div>
    <div class="sp-row"><span>Terbilang</span><span>:</span><span>{{ $words }}</span></div>
    <div class="sp-row"><span>Untuk</span><span>:</span><span>Biaya perjalanan dinas {{ $travel->purpose }} ke {{ $travel->place() }}, dengan rincian:</span></div>
    <table><thead><tr><th>Nama</th>@foreach(TravelCost::COMPONENTS as $label)<th>{{ $label }}</th>@endforeach<th>Jumlah</th></tr></thead><tbody>@foreach($travel->participants as $person)<tr><td>{{ $person->participant_name }}</td>@foreach(TravelCost::COMPONENTS as $key => $label)<td style="text-align:right;">{{ number_format($person->{$key.'_amount'}, 0, ',', '.') }}</td>@endforeach<td style="text-align:right;">{{ number_format($person->total(), 0, ',', '.') }}</td></tr>@endforeach</tbody></table>
    <div class="sp-signs"><div class="sp-sign">Menyetujui,<br>Kuasa Pengguna Anggaran<span>{{ $travel->approver->name }}</span>NIP. {{ $travel->approver->employee_number }}</div><div class="sp-sign"><br>Bendahara Pengeluaran<span>&nbsp;</span>NIP.</div><div class="sp-sign">Probolinggo, ....................<br>Penerima<span>{{ $leader->participant_name }}</span>{{ $leader->employee_number ? 'NIP. '.$leader->employee_number : '' }}</div></div>
</div>
@endif
@endsection
