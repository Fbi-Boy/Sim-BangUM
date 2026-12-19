@extends('layouts.app')
@section('title', 'Detail Kejadian')

@section('content')
@php use App\Models\BlockedIp; use App\Models\SecurityThreat; @endphp
<x-page-head :title="$threat->label()" :desc="'Risiko '.mb_strtolower(SecurityThreat::SEVERITIES[$threat->severity]).' · '.SecurityThreat::STATUSES[$threat->status]" :back="route('super-admin.security.index')" back-label="Kembali ke Keamanan">
    @if($threat->impact)<x-button :href="route('super-admin.security.report', $threat)">Laporan Insiden</x-button>@endif
</x-page-head>
@include('partials.flash')
<div class="iv-grid">
    <div>
        <div class="table-card iv-card"><h3>Rincian</h3>
            <x-detail-rows :rows="['Terjadi' => $threat->hits.' kali', 'Pertama' => $threat->first_seen_at->format('d-m-Y H:i:s'), 'Terakhir' => $threat->last_seen_at->format('d-m-Y H:i:s'), 'Alamat IP' => $threat->ip_address ?? '-', 'Akun' => $threat->user ? $threat->user->name.' ('.$threat->user->email.')' : 'Belum masuk', 'Halaman dituju' => $threat->target, 'Yang terdeteksi' => $threat->evidence, 'Perangkat' => $threat->user_agent, 'Dampak' => $threat->impact, 'Penanganan' => $threat->handling_note, 'Ditangani oleh' => $threat->handler ? $threat->handler->name.', '.$threat->handled_at->format('d-m-Y H:i') : null]" /></div>
        <div class="table-card"><h3 class="iv-title">Aktivitas dari alamat IP ini</h3>
            <div class="table-wrap"><table class="data-table" style="min-width:0;"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th></tr></thead><tbody>
            @forelse($activity as $log)<tr><td style="white-space:nowrap;">{{ $log->created_at->format('d-m-Y H:i:s') }}</td><td>{{ $log->actorName() }}</td><td style="white-space:normal; overflow-wrap:anywhere;"><b>{{ $log->verb() }}</b><div class="cell-sub">{{ $log->description }}</div></td></tr>
            @empty<tr><td colspan="3"><div class="empty-state"><h3>Tidak ada aktivitas lain</h3></div></td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
    <div>
        <div class="table-card iv-card"><h3>Yang perlu dilakukan</h3><p class="iv-text" style="margin:0;">{{ $threat->advice() }}</p>
            @if($threat->severity === 'high')<p class="iv-text" style="margin:12px 0 0;">Kalau terbukti insiden, sampaikan Laporan Insiden ke tim tanggap insiden siber (CSIRT) kabupaten. Insiden berisiko tinggi wajib diteruskan ke tim sektoral dengan tembusan ke BSSN.</p>@endif
        </div>
        @unless($threat->isResolved())
        <div class="table-card iv-card"><h3>Penanganan</h3>
            <form method="POST" action="{{ route('super-admin.security.update', $threat) }}" class="iv-form">@csrf @method('PUT')
                <div><label class="form-label" for="status">Hasil pemeriksaan *</label><select name="status" id="status" class="form-control" required>
                    @foreach(['incident' => 'Insiden, masih ditangani', 'handled' => 'Selesai ditangani', 'false_alarm' => 'Bukan ancaman'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $threat->status === 'incident' ? 'handled' : null) === $value)>{{ $label }}</option>@endforeach</select></div>
                <div><label class="form-label" for="handling_note">Tindakan *</label><textarea name="handling_note" id="handling_note" class="form-control" rows="3" maxlength="1000" required>{{ old('handling_note', $threat->handling_note) }}</textarea></div>
                <div><label class="form-label" for="impact">Dampak (wajib untuk insiden)</label><textarea name="impact" id="impact" class="form-control" rows="3" maxlength="1000" placeholder="Akun atau data yang terkena">{{ old('impact', $threat->impact) }}</textarea></div>
                <x-button type="submit" block submit-loading>Simpan</x-button>
            </form>
        </div>
        @endunless
        @if($threat->ip_address)
        <div class="table-card iv-card"><h3>Blokir alamat IP</h3>
            @if($block)<p class="iv-text">Sedang diblokir {{ $block->expires_at ? 'sampai '.$block->expires_at->format('d-m-Y H:i') : 'sampai dibuka' }}.</p><form method="POST" action="{{ route('super-admin.security.unblock', $block) }}">@csrf @method('DELETE')<x-button type="submit" variant="secondary" block>Buka Blokir</x-button></form>
            @elseif($threat->ip_address === request()->ip())<p class="iv-text" style="margin:0;">Ini alamat yang sedang Anda pakai, jadi tidak bisa diblokir.</p>
            @else<form method="POST" action="{{ route('super-admin.security.block') }}" class="iv-form" onsubmit="return confirm('Semua orang dari alamat ini tidak bisa membuka aplikasi. Lanjutkan?');">@csrf<input type="hidden" name="ip_address" value="{{ $threat->ip_address }}"><input type="hidden" name="reason" value="{{ $threat->label() }}">
                <div><label class="form-label" for="hours">Lama</label><select name="hours" id="hours" class="form-control">@foreach(BlockedIp::DURATIONS as $hours => $label)<option value="{{ $hours }}" @selected($hours === 24)>{{ $label }}</option>@endforeach</select></div><x-button type="submit" variant="danger-soft" block>Blokir</x-button></form>@endif
        </div>
        @endif
    </div>
</div>
@endsection
