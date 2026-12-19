@props(['cards'])

{{-- Kartu angka di atas tabel. $cards: [warna (blue/amber/green/red), nama, angka atau teks, ikon dari RoleDashboard::ICONS] --}}
<div class="stat-grid">
    @foreach ($cards as [$tone, $label, $value, $icon])
        <div class="stat-card">
            <div class="stat-ico {{ $tone }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! \App\Support\RoleDashboard::ICONS[$icon] !!}</svg></div>
            <div><div class="stat-val" data-convert="digit" @if (is_string($value)) style="font-size:17px;" @endif>{{ is_string($value) ? $value : number_format($value, 0, ',', '.') }}</div><div class="stat-lbl" data-translate>{{ $label }}</div></div>
        </div>
    @endforeach
</div>
