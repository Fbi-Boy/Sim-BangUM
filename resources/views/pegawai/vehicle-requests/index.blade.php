@extends('layouts.app')
@section('title', 'Permohonan Kendaraan Saya')

@section('content')
<style>
    /* ===== Plat nomor ===== */
    .plate {
        display: inline-block; padding: 3px 10px; border-radius: 7px; border: 1.5px solid var(--text-main); font-size: 12px; font-weight: 700;
        letter-spacing: 1px; font-variant-numeric: tabular-nums; color: var(--text-main); background: var(--bg-card);
    }
    .time-range { display: flex; flex-direction: column; gap: 2px; white-space: nowrap; }
    .time-range .t1 { font-weight: 500; }
    .time-range .t2 { font-size: 11.5px; color: var(--text-muted); }
</style>

@php
    $onPage    = $requests->count();

    $labels = [
        'submitted' => 'Diajukan', 'approved' => 'Disetujui', 'assigned' => 'Ditugaskan',
        'completed' => 'Selesai', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
    ];
    $labelOf = fn($s) => $labels[strtolower((string) $s)] ?? $s;
    $badgeOf = fn($s) => match (strtolower((string) $s)) {
        'submitted'              => 'badge-warning',
        'approved', 'assigned'   => 'badge-info',
        'completed'              => 'badge-success',
        'rejected', 'cancelled'  => 'badge-danger',
        default                  => 'badge-muted',
    };
@endphp

<!-- ===== KOTAK PANJANG (BANNER) ===== -->
<x-page-hero title="Permohonan Kendaraan Saya" desc="Ajukan kendaraan dinas untuk perjalanan Anda dan pantau penugasan mobil serta statusnya di sini.">
    <x-slot:art>
            <svg viewBox="0 0 290 140" fill="none">
                <circle cx="150" cy="66" r="58" fill="rgba(255,255,255,.10)"/>
                <circle cx="150" cy="66" r="38" fill="rgba(255,255,255,.10)"/>

                <!-- awan -->
                <g><ellipse cx="230" cy="26" rx="20" ry="7" fill="#fff" opacity=".7"/><ellipse cx="220" cy="22" rx="11" ry="6" fill="#fff" opacity=".7"/></g>
                <g><ellipse cx="90" cy="36" rx="15" ry="5.5" fill="#fff" opacity=".6"/><ellipse cx="82" cy="32" rx="8" ry="4.5" fill="#fff" opacity=".6"/></g>

                <!-- jalan -->
                <rect x="0" y="108" width="290" height="20" rx="10" fill="rgba(15,23,42,.28)"/>
                <line x1="0" y1="118" x2="290" y2="118" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-dasharray="14 14" opacity=".75"/>

                <!-- garis kecepatan di belakang mobil -->
                <g stroke="#fff" stroke-width="2.4" stroke-linecap="round">
                    <line    x1="40" y1="74" x2="68" y2="74"/>
                    <line x1="28" y1="86" x2="62" y2="86"/>
                    <line x1="46" y1="98" x2="70" y2="98"/>
                </g>

                <!-- mobil -->
                <g>
                    <path d="M92 100 L98 80 Q101 72 110 72 L152 72 Q161 72 167 79 L182 92 L196 95 Q204 97 204 104 L204 108 L92 108 Z" fill="#fff"/>
                    <path d="M108 76 L118 76 L118 90 L100 90 Z" fill="#bfdbfe"/>
                    <path d="M124 76 L152 76 Q157 76 161 81 L170 90 L124 90 Z" fill="#bfdbfe"/>
                    <rect x="196" y="97" width="8" height="5" rx="2.5" fill="#fbbf24"/>
                    <rect x="92" y="97" width="6" height="5" rx="2.5" fill="#f87171"/>
                    <rect x="130" y="94" width="14" height="3" rx="1.5" fill="#cbd5e1"/>
                    <g><circle cx="118" cy="108" r="11" fill="#1e293b"/><circle cx="118" cy="108" r="5" fill="#cbd5e1"/><path d="M118 103v10M113 108h10" stroke="#64748b" stroke-width="1.6" stroke-linecap="round"/></g>
                    <g><circle cx="178" cy="108" r="11" fill="#1e293b"/><circle cx="178" cy="108" r="5" fill="#cbd5e1"/><path d="M178 103v10M173 108h10" stroke="#64748b" stroke-width="1.6" stroke-linecap="round"/></g>
                </g>

                <circle cx="254" cy="52" r="4" fill="#fff" opacity=".8"/>
                <circle cx="30" cy="40" r="3" fill="#fff" opacity=".7"/>
            </svg>
    </x-slot:art>
</x-page-hero>

<!-- ===== KARTU STATISTIK ===== -->
<x-stat-cards :cards="[
    ['blue', 'Total Permohonan', $counts->sum(), 'car'],
    ['amber', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'clock'],
    ['green', 'Ditugaskan', $counts->get('assigned', 0), 'key'],
    ['blue', 'Selesai', $counts->get('completed', 0), 'check'],
]" />

<!-- ===== TABEL ===== -->
<div class="table-card">
    <x-table-head title="Daftar Permohonan Saya" :labels="array_intersect_key($labels, \App\Models\VehicleRequest::STATUS_LABELS)" :counts="$counts" placeholder="Cari nomor, tujuan, plat...">
        <x-button :href="route('pegawai.vehicle-requests.create')">Ajukan Permohonan</x-button>
    </x-table-head>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th data-translate>No</th>
                    <th data-translate>Tujuan</th>
                    <th data-translate>Jadwal</th>
                    <th data-translate>Kendaraan</th>
                    <th data-translate>Status</th>
                </tr>
            </thead>
            <tbody id="myVehBody">
                @foreach($requests as $r)
                    @php
                        $plate = $r->vehicle?->license_plate;
                        $day   = $r->starts_at?->format('d-m-Y') ?? '-';
                        $hour  = $r->starts_at?->format('H:i') ?? '-';
                        $label = $labelOf($r->status);
                    @endphp
                    <tr>
                        <td><span class="code-tag" data-convert="full">{{ $r->request_number }}</span></td>
                        <td><div class="cell-main" style="min-width:170px"><span class="cell-title">{{ $r->destination }}</span></div></td>
                        <td>
                            <div class="time-range" data-convert="digit">
                                <span class="t1">{{ $day }}</span>
                                <span class="t2">{{ $hour }}</span>
                            </div>
                        </td>
                        <td>
                            @if($plate)
                                <span class="plate" data-convert="full">{{ $plate }}</span>
                            @else
                                <span class="badge badge-muted" data-translate>Belum ditugaskan</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $badgeOf($r->status) }}"><span class="dot"></span><span data-translate>{{ $label }}</span></span>@if($r->assignment && in_array($r->status, ['assigned', 'completed'], true))<div class="cell-sub" style="margin-top:5px;">Pengemudi: {{ $r->assignment->driver->name }}</div>@endif @include('partials.rejection-reason', ['item' => $r])@include('partials.request-documents', ['item' => $r])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="empty-state" id="emptyServer" @if($onPage > 0) hidden @endif>
        <div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 17h14M5 17a2 2 0 11-4 0 2 2 0 014 0zm18 0a2 2 0 11-4 0 2 2 0 014 0zM3 17V9l2-4h10l4 4h2v8M9 9h6"/></svg></div>
        <h3 data-translate>Tidak ada permohonan</h3>
        <p data-translate>Ubah pencarian dan filter, atau buat yang baru lewat tombol di atas tabel.</p>
    </div>

    <x-pagination :paginator="$requests" item-label="permohonan" />
</div>
@endsection
