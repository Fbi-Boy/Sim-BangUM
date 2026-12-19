@extends('layouts.app')
@section('title', 'Keamanan Siber')

@section('content')
@php
    use App\Models\BlockedIp; use App\Models\SecurityThreat;
    $severityBadge = ['high' => 'badge-danger', 'medium' => 'badge-warning', 'low' => 'badge-info'];
    $safe = collect($checks)->where('ok', true)->count();
@endphp
<x-page-hero title="Keamanan Siber" desc="Kejadian mencurigakan yang terdeteksi otomatis di aplikasi ini, beserta penanganannya." icons="key,shield,pulse" />
@include('partials.flash')
<x-stat-cards :cards="[
    ['blue', 'Total Kejadian', $counts->sum(), 'shield'],
    ['red', 'Perlu Diperiksa', $counts['open'], 'clock'],
    ['amber', 'Insiden Ditangani', $counts['incident'], 'pulse'],
    ['green', 'Selesai', $counts['handled'], 'check'],
]" />

<div class="table-card">
    <x-table-head title="Daftar Kejadian" :labels="SecurityThreat::STATUSES" :counts="$counts" :fields="['type', 'severity']" placeholder="Cari alamat IP atau nama...">
        <x-slot:filter>
            @foreach([['type', 'Semua jenis', collect(SecurityThreat::TYPES)->map(fn ($type) => $type[0])], ['severity', 'Semua risiko', SecurityThreat::SEVERITIES]] as [$name, $label, $options])
                <select name="{{ $name }}" class="form-control" aria-label="{{ $label }}"><option value="">{{ $label }}</option>@foreach($options as $value => $text)<option value="{{ $value }}" @selected(request($name) === $value)>{{ $text }}</option>@endforeach</select>
            @endforeach
        </x-slot:filter>
    </x-table-head>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Kejadian</th><th>Risiko</th><th>Asal</th><th>Terakhir Terjadi</th><th>Status</th><th class="col-action">Aksi</th></tr></thead>
        <tbody>
        @forelse($threats as $threat)
            <tr>
                <td style="min-width:240px; white-space:normal;"><div class="cell-title">{{ $threat->label() }}</div><div class="cell-sub" style="overflow-wrap:anywhere;">{{ $threat->evidence ?? $threat->target }}</div></td>
                <td><span class="badge {{ $severityBadge[$threat->severity] }}">{{ SecurityThreat::SEVERITIES[$threat->severity] }}</span></td>
                <td>{{ $threat->ip_address ?? '-' }}@if($threat->user)<div class="cell-sub">{{ $threat->user->name }}</div>@endif</td>
                <td style="white-space:nowrap;">{{ $threat->last_seen_at->format('d-m-Y H:i') }}<div class="cell-sub">{{ $threat->hits }} kali</div></td>
                <td style="{{ $threat->isResolved() ? 'color:var(--text-muted);' : 'font-weight:600;' }}">{{ SecurityThreat::STATUSES[$threat->status] }}</td>
                <td class="col-action"><x-button :href="route('super-admin.security.show', $threat)" :variant="$threat->isResolved() ? 'secondary' : 'primary'" size="sm">{{ $threat->isResolved() ? 'Lihat' : 'Tangani' }}</x-button></td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state"><h3>Tidak ada kejadian</h3><p>Percobaan serangan akan muncul di sini secara otomatis.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pagination :paginator="$threats" item-label="kejadian" />
</div>
<div class="iv-grid" style="margin-top:20px;">
    <div class="table-card iv-card">
        <h3>Pengaturan keamanan ({{ $safe }} dari {{ count($checks) }} aman)</h3>
        @foreach(collect($checks)->sortBy('ok') as $check)
            <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; padding:11px 0; border-top:1px solid var(--border-color);"><div><b style="font-size:13.5px; font-weight:600; color:var(--text-main);">{{ $check['label'] }}</b>@unless($check['ok'])<div class="cell-sub">{{ $check['advice'] }}</div>@endunless</div><span class="badge {{ $check['ok'] ? 'badge-success' : 'badge-warning' }}" style="white-space:nowrap;">{{ $check['ok'] ? 'Aman' : 'Belum aman' }}</span></div>
        @endforeach
    </div>
    <div class="table-card iv-card">
        <h3>Blokir alamat IP</h3>
        <form method="POST" action="{{ route('super-admin.security.block') }}" class="iv-form" onsubmit="return confirm('Semua orang dari alamat ini tidak bisa membuka aplikasi. Lanjutkan?');">@csrf
            <div><label class="form-label" for="ip_address">Alamat IP *</label><input name="ip_address" id="ip_address" class="form-control" required maxlength="45" value="{{ old('ip_address') }}"></div>
            <div><label class="form-label" for="reason">Alasan *</label><input name="reason" id="reason" class="form-control" required maxlength="255" value="{{ old('reason') }}"></div>
            <div><label class="form-label" for="hours">Lama</label><select name="hours" id="hours" class="form-control">@foreach(BlockedIp::DURATIONS as $hours => $label)<option value="{{ $hours }}" @selected((int) old('hours', 24) === $hours)>{{ $label }}</option>@endforeach</select></div>
            <x-button type="submit" variant="danger-soft" block>Blokir</x-button>
        </form>
        @foreach($blocked as $block)
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:12px; padding-top:12px; border-top:1px solid var(--border-color);"><div><b style="font-size:13.5px;">{{ $block->ip_address }}</b><div class="cell-sub">{{ $block->reason }}, {{ $block->expires_at ? 'sampai '.$block->expires_at->format('d-m-Y H:i') : 'sampai dibuka' }}</div></div><form method="POST" action="{{ route('super-admin.security.unblock', $block) }}" onsubmit="return confirm('Buka blokir alamat ini?');">@csrf @method('DELETE')<x-button type="submit" variant="secondary" size="sm">Buka</x-button></form></div>
        @endforeach
    </div>
</div>
@endsection
