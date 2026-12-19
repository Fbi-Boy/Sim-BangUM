@extends('layouts.app')
@section('title', 'Permohonan Kendaraan')

@section('content')
@include('partials.flash')
<style>
    /* ================= TABEL ================= */
    .data-table tbody tr.is-pending td:first-child { box-shadow: inset 3px 0 0 #f59e0b; }
    .dest { display: flex; align-items: center; gap: 10px; min-width: 160px; }
    .dest-ico { width: 30px; height: 30px; flex-shrink: 0; border-radius: 10px; display: grid; place-items: center; background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); }
    .dest-ico svg { width: 15px; height: 15px; }
    .dest-name { font-weight: 600; color: var(--text-main); line-height: 1.35; }

    .when { display: flex; flex-direction: column; gap: 2px; white-space: nowrap; }
    .when-date { display: inline-flex; align-items: center; gap: 6px; font-weight: 600; color: var(--text-main); }
    .when-date svg { width: 13px; height: 13px; color: var(--text-muted); }
    .when-time { font-size: 11.5px; color: var(--text-muted); padding-left: 19px; }

    /* form penugasan */
    .no-act { color: var(--text-muted); }

    .vr-empty-ico { position: relative; }

</style>

@php
    $onPage   = $requests->count();
    $total    = $counts->sum();
    $toAssign = $counts['approved'];
    $initialsOf = fn($name) => mb_strtoupper(collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn($w) => mb_substr($w, 0, 1))->join(''));
@endphp

<!-- HERO -->
<x-page-hero title="Permohonan Kendaraan" desc="Tinjau permohonan kendaraan dinas dan tugaskan mobil serta pengemudi.">
    <x-slot:badge>@if($toAssign > 0)<b data-convert="digit">{{ number_format($toAssign, 0, ',', '.') }}</b> <span data-translate>Menunggu penugasan</span>@endif</x-slot:badge>
    <x-slot:art>
        <svg viewBox="0 0 360 130" fill="none">
            <path stroke="rgba(255,255,255,.16)" stroke-width="14" stroke-linecap="round" d="M20 96 C 90 96, 90 36, 160 52 S 280 100, 330 34"/>
            <path stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-dasharray="2 9" d="M20 96 C 90 96, 90 36, 160 52 S 280 100, 330 34"/>
            <circle cx="20" cy="96" r="12" stroke="rgba(255,255,255,.6)" stroke-width="2"/>
            <circle fill="#fff" cx="20" cy="96" r="6"/>
            <g>
                <path d="M330 34s-12-11-12-20a12 12 0 0 1 24 0c0 9-12 20-12 20z" fill="#fb7185"/>
                <circle cx="330" cy="14" r="4.5" fill="#fff"/>
            </g>
            <g transform="translate(150 22) rotate(14) scale(.95)">
                <path d="M3 20v-4q0-3 3-4l10-2 6-6q1-1 3-1h13q2 0 3 1l5 6 7 1q3 1 3 4v5q0 1-1 1H4q-1 0-1-1z" fill="#fff"/>
                <path d="M21 10l4-4h8v6zM36 6h4l4 6h-8z" fill="#93c5fd"/>
                <circle cx="16" cy="21" r="4.5" fill="#1e293b"/><circle cx="16" cy="21" r="2" fill="#cbd5e1"/>
                <circle cx="46" cy="21" r="4.5" fill="#1e293b"/><circle cx="46" cy="21" r="2" fill="#cbd5e1"/>
            </g>
        </svg>
    </x-slot:art>
</x-page-hero>

<!-- STATISTIK -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-ico blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 17h14M5 17a2 2 0 11-4 0 2 2 0 014 0zm18 0a2 2 0 11-4 0 2 2 0 014 0zM3 17V9l2-4h10l4 4h2v8M9 9h6"/></svg></div>
        <div>
            <div class="stat-val" data-convert="digit">{{ number_format($total, 0, ',', '.') }}</div>
            <div class="stat-lbl" data-translate>Total permohonan</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-ico amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
        <div>
            <div class="stat-val" data-convert="digit">{{ number_format($toAssign, 0, ',', '.') }}</div>
            <div class="stat-lbl"><span data-translate>Menunggu penugasan</span></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-ico green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg></div>
        <div>
            <div class="stat-val" data-convert="digit">{{ number_format($availableCount, 0, ',', '.') }}</div>
            <div class="stat-lbl" data-translate>Kendaraan tersedia</div>
        </div>
    </div>
</div>

<!-- TABEL -->
<div class="table-card">
    <x-table-head title="Daftar Permohonan Kendaraan" :labels="\App\Models\VehicleRequest::STATUS_LABELS" :counts="$counts" placeholder="Cari nomor, pemohon, tujuan, plat..." />

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th data-translate>No</th>
                    <th data-translate>Pemohon</th>
                    <th data-translate>Tujuan</th>
                    <th data-translate>Jadwal</th>
                    <th data-translate>Status</th>
                    <th class="col-action" data-translate>Aksi</th>
                </tr>
            </thead>
            <tbody id="reqBody">
                @foreach($requests as $r)
                    @php
                        $who   = $r->requester?->name ?? '-';
                        $date  = $r->starts_at?->format('d-m-Y') ?? '-';
                        $time  = $r->starts_at?->format('H:i') ?? '';
                    @endphp
                    <tr class="{{ $r->status === 'approved' ? 'is-pending' : '' }}">
                        <td><span class="code-tag" data-convert="full">{{ $r->request_number }}</span>@include('partials.request-documents', ['item' => $r])</td>
                        <td>
                            <div class="person">
                                <div class="avatar-sm">{{ $initialsOf($who) ?: '?' }}</div>
                                <span data-convert="full">{{ $who }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="dest">
                                <span class="dest-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                                <span class="dest-name">{{ $r->destination }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="when">
                                <span class="when-date">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                    <span data-convert="digit">{{ $date }}</span>
                                </span>
                                @if($time)<span class="when-time" data-convert="digit">{{ $time }}</span>@endif
                            </div>
                        </td>
                        <td><span class="badge {{ $r->statusBadge() }}"><span class="dot"></span><span data-translate>{{ $r->statusLabel() }}</span></span>
                            @if($r->assignment && in_array($r->status, ['assigned', 'completed'], true))<div class="cell-sub" style="margin-top:5px;">{{ $r->vehicle?->license_plate }} · {{ $r->assignment->driver->name }}<br>{{ $r->assignment->statusLabel() }}</div>@endif</td>
                        <td class="col-action">
                            <a href="{{ route('admin.kendaraan.requests.show', $r) }}" class="btn-open">{{ $r->status === 'approved' ? 'Tugaskan' : 'Buka' }}</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="empty-state" id="emptyServer" @if($onPage > 0) hidden @endif>
        <div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 17h14M5 17a2 2 0 11-4 0 2 2 0 014 0zm18 0a2 2 0 11-4 0 2 2 0 014 0zM3 17V9l2-4h10l4 4h2v8M9 9h6"/></svg></div>
        <h3 data-translate>Permohonan tidak ditemukan</h3>
        <p data-translate>Belum ada permohonan, atau ubah pencarian dan filternya.</p>
    </div>

    <x-pagination :paginator="$requests" item-label="permohonan" />
</div>
@endsection
