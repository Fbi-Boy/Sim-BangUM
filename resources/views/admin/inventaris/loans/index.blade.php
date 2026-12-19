@extends('layouts.app')
@section('title', 'Peminjaman Aset')

@section('content')
<style>
    .code-tag {
        display: inline-block; padding: 3px 9px; border-radius: 8px; font-size: 12px; font-weight: 600;
        font-variant-numeric: tabular-nums; letter-spacing: .2px; background: var(--bg-soft, #f3f6fd); color: var(--text-main);
    }
    .act-form { display: inline-block; margin: 0; }
    .btn-act {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 10px; border: none; cursor: pointer;
        font-family: inherit; font-size: 12.5px; font-weight: 600; transition: background .2s, color .2s, transform .15s;
    }
    .btn-act svg { width: 14px; height: 14px; }
    .btn-act:hover { transform: translateY(-1px); }
    .btn-act.approve { background: rgba(16,185,129,.13); color: #059669; }
    .btn-act.approve:hover { background: #059669; color: #fff; }
    .btn-act.return  { background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); }
    .btn-act.return:hover { background: #2563eb; color: #fff; }
    body.dark-mode .btn-act.approve { color: #34d399; }
    body.dark-mode .btn-act.approve:hover { background: #10b981; color: #fff; }
    .no-act { color: var(--text-muted); font-size: 12px; }
</style>

<x-page-hero title="Peminjaman Aset" desc="Serahkan aset yang sudah disetujui pejabat dan catat pengembaliannya." icons="users,box,calendar" />
@include('partials.flash')

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-ico amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['submitted'] }}</div><div class="stat-lbl" data-translate>Menunggu Persetujuan</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['approved'] }}</div><div class="stat-lbl" data-translate>Siap Diserahkan</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h12M12 6l6 6-6 6"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['issued'] + $counts['overdue'] }}</div><div class="stat-lbl" data-translate>Sedang Dipinjam</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-ico red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg></div>
        <div><div class="stat-val" data-convert="digit">{{ $counts['overdue'] }}</div><div class="stat-lbl" data-translate>Terlambat Kembali</div></div>
    </div>
</div>

<div class="table-card">
    <x-table-head title="Daftar Peminjaman Aset" :labels="\App\Models\AssetLoan::STATUS_LABELS" :counts="$counts" placeholder="Cari nomor, aset, peminjam..." />

    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th data-translate>No Pinjaman</th><th data-translate>Aset</th><th data-translate>Peminjam</th><th data-translate>Batas Kembali</th><th data-translate>Status</th><th class="col-action"></th></tr></thead>
            <tbody>
                @foreach($loans as $l)
                    <tr data-href="{{ route('admin.inventaris.loans.show', $l) }}" style="cursor:pointer;">
                        <td><span class="code-tag">{{ $l->loan_number }}</span></td>
                        <td><div class="cell-main" style="min-width:160px"><span class="cell-title">{{ $l->asset->name ?? '-' }}</span>@include('partials.request-documents', ['item' => $l])</div></td>
                        <td>{{ $l->requester->name ?? '-' }}</td>
                        <td style="white-space:nowrap">{{ $l->expected_return_at->format('d-m-Y') }}</td>
                        <td><span class="badge {{ $l->statusBadge() }}"><span class="dot"></span>{{ $l->statusLabel() }}</span></td>
                        <td class="col-action">
                            @if($l->status === 'approved' && $l->asset?->status === 'available')
                                <form method="POST" action="{{ route('admin.inventaris.loans.issue', $l) }}" style="display:inline-block; margin:0;">@csrf<x-button type="submit" variant="success-soft" size="sm" submit-loading>Serahkan</x-button></form>
                            @endif
                            <a href="{{ route('admin.inventaris.loans.show', $l) }}" class="btn-open">{{ $l->status === 'issued' ? 'Catat Kembali' : 'Detail' }}</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($loans->isEmpty())
        <div class="empty-state"><h3 data-translate>Data tidak ditemukan</h3><p data-translate>Pengajuan peminjaman dari pegawai akan muncul di sini.</p></div>
    @endif
    <x-pagination :paginator="$loans" item-label="peminjaman" />
</div>
@endsection
