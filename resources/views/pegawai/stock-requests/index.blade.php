@extends('layouts.app')
@section('title', 'Permintaan ATK Saya')

@section('content')
<style>
    /* ===== Daftar item ===== */
    .item-list { display: flex; flex-wrap: wrap; gap: 6px; min-width: 200px; max-width: 360px; }
    .item-chip {
        display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 500;
        background: var(--bg-soft, #f3f6fd); color: var(--text-main); border: 1px solid var(--border-color);
    }
    .item-chip b { color: var(--accent, #2563eb); font-weight: 700; font-variant-numeric: tabular-nums; }
</style>

@php
    $onPage    = $requests->count();

    $labels = [
        'submitted' => 'Diajukan', 'approved' => 'Disetujui', 'issued' => 'Diserahkan',
        'fulfilled' => 'Terpenuhi', 'completed' => 'Selesai', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
    ];
    $labelOf = fn($s) => $labels[strtolower((string) $s)] ?? $s;
    $badgeOf = fn($s) => match (strtolower((string) $s)) {
        'submitted'                                  => 'badge-warning',
        'approved', 'issued'                         => 'badge-info',
        'fulfilled', 'completed'                     => 'badge-success',
        'rejected', 'cancelled'                      => 'badge-danger',
        default                                      => 'badge-muted',
    };
@endphp

<!-- ===== KOTAK PANJANG (BANNER) ===== -->
<x-page-hero title="Permintaan ATK Saya" desc="Ajukan kebutuhan alat tulis kantor untuk bagian Anda dan pantau status persetujuannya di sini.">
    <x-slot:art>
            <svg viewBox="0 0 200 130" fill="none">
                <circle cx="104" cy="68" r="54" fill="rgba(255,255,255,.10)"/>
                <circle cx="104" cy="68" r="36" fill="rgba(255,255,255,.10)"/>
                <g><rect x="44" y="26" width="72" height="88" rx="10" fill="rgba(255,255,255,.55)" transform="rotate(-9 80 70)"/></g>
                <g>
                    <rect x="68" y="20" width="76" height="92" rx="11" fill="#fff"/>
                    <rect x="80" y="34" width="30" height="7" rx="3.5" fill="#2563eb"/>
                    <rect x="80" y="48" width="52" height="5" rx="2.5" fill="#cbd5e1"/>
                    <rect x="80" y="59" width="44" height="5" rx="2.5" fill="#cbd5e1"/>
                    <rect x="80" y="70" width="50" height="5" rx="2.5" fill="#cbd5e1"/>
                    <rect x="80" y="86" width="28" height="13" rx="6.5" fill="#10b981"/>
                    <path d="M87 92.5l3.5 3.5 6.5-7" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
                <g>
                    <rect x="134" y="74" width="50" height="34" rx="8" fill="#fbbf24"/>
                    <path d="M138 80l21 16 21-16" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
                <circle cx="156" cy="30" r="4" fill="#fff" opacity=".8"/>
                <circle cx="30" cy="48" r="3" fill="#fff" opacity=".7"/>
            </svg>
    </x-slot:art>
</x-page-hero>

<!-- ===== KARTU STATISTIK ===== -->
<x-stat-cards :cards="[
    ['blue', 'Total Permintaan', $counts->sum(), 'file'],
    ['amber', 'Menunggu Persetujuan', $counts->get('submitted', 0), 'clock'],
    ['green', 'Disetujui', $counts->get('approved', 0), 'check'],
    ['blue', 'Sudah Diserahkan', $counts->get('issued', 0), 'box'],
]" />

<!-- ===== TABEL ===== -->
<div class="table-card">
    <x-table-head title="Daftar Permintaan Saya" :labels="array_intersect_key($labels, \App\Models\StockRequest::STATUS_LABELS)" :counts="$counts" placeholder="Cari nomor, keperluan, item...">
        <x-button :href="route('pegawai.stock-requests.create')">Ajukan Permintaan</x-button>
    </x-table-head>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th data-translate>No</th>
                    <th data-translate>Keperluan</th>
                    <th data-translate>Item</th>
                    <th data-translate>Status</th>
                </tr>
            </thead>
            <tbody id="myReqBody">
                @foreach($requests as $r)
                    @php
                        $label    = $labelOf($r->status);
                    @endphp
                    <tr>
                        <td><span class="code-tag" data-convert="full">{{ $r->request_number }}</span></td>
                        <td><div class="cell-main" style="min-width:180px"><span class="cell-title">{{ $r->purpose }}</span></div></td>
                        <td>
                            <div class="item-list">
                                @forelse($r->items as $it)
                                    <span class="item-chip">{{ $it->supplyItem?->name ?? '-' }} <b data-convert="digit">×{{ $it->requested_quantity }}</b></span>
                                @empty
                                    <span class="cell-sub">-</span>
                                @endforelse
                            </div>
                        </td>
                        <td><span class="badge {{ $badgeOf($r->status) }}"><span class="dot"></span><span data-translate>{{ $label }}</span></span>@include('partials.rejection-reason', ['item' => $r])@include('partials.request-documents', ['item' => $r])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="empty-state" id="emptyServer" @if($onPage > 0) hidden @endif>
        <div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 12h6M9 16h4"/></svg></div>
        <h3 data-translate>Tidak ada permintaan</h3>
        <p data-translate>Ubah pencarian dan filter, atau buat yang baru lewat tombol di atas tabel.</p>
    </div>

    <x-pagination :paginator="$requests" item-label="permintaan" />
</div>
@endsection
