@extends('layouts.app')
@section('title', 'Susunan Acara')

@section('content')
@php use App\Models\EventGuest; $multi = ! $event->starts_at->isSameDay($event->ends_at); $guests = $event->guests->where('attendance', '!=', 'absent')->values(); @endphp
@include('admin.barang-daerah._print-style')
<style>@media print { @page { size:A4 portrait; margin:15mm; } }</style>
<x-page-head title="Susunan Acara" desc="Siap dicetak untuk pembawa acara dan petugas." :back="route('admin.protokol.events.show', $event)" back-label="Kembali ke Detail Kegiatan">
    <x-button onclick="window.print()">Cetak</x-button>
</x-page-head>
<div class="table-card bm-card">
    <div style="text-align:center; margin-bottom:18px; line-height:1.6; font-size:14px; color:var(--text-main);"><strong>SUSUNAN ACARA<br>{{ mb_strtoupper($event->title) }}</strong><br>{{ $event->starts_at->locale('id')->translatedFormat('l, j F Y') }}{{ $multi ? ' s/d '.$event->ends_at->locale('id')->translatedFormat('l, j F Y') : '' }}<br>{{ $event->place() }}{{ $event->dress_code ? ' · Pakaian: '.$event->dress_code : '' }}</div>
    <table class="data-table"><thead><tr><th>Waktu</th><th>Acara</th><th>Pengisi</th></tr></thead><tbody>
        @forelse($event->agendas as $a)<tr><td style="white-space:nowrap;">{{ $multi ? $a->starts_at->format('d-m ') : '' }}{{ $a->starts_at->format('H.i') }}–{{ $a->ends_at->format('H.i') }}</td><td>{{ $a->agenda_title }}</td><td>{{ $a->person_in_charge ?? '-' }}</td></tr>@empty<tr><td colspan="3">Susunan acara belum diisi.</td></tr>@endforelse
    </tbody></table>
    @if($guests->isNotEmpty())
        <h3 style="margin-top:22px;">Urutan Tempat Duduk</h3>
        <table class="data-table"><thead><tr><th>No</th><th>Nama</th><th>Jabatan</th></tr></thead><tbody>@foreach($guests as $g)<tr><td>{{ $loop->iteration }}</td><td>{{ $g->name }}</td><td>{{ $g->position }}</td></tr>@endforeach</tbody></table>
    @endif
    @if($event->tasks->isNotEmpty())
        <h3 style="margin-top:22px;">Petugas</h3>
        <table class="data-table"><thead><tr><th>Tugas</th><th>Petugas</th></tr></thead><tbody>@foreach($event->tasks as $t)<tr><td>{{ $t->task_title }}</td><td>{{ $t->assignee?->name ?? '-' }}</td></tr>@endforeach</tbody></table>
    @endif
</div>
@endsection
