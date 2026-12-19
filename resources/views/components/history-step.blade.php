{{-- Satu titik riwayat. depth lebih dari 0 digambar sebagai cabang. --}}
@props(['time', 'name', 'by' => null, 'note' => null, 'tone' => 'info', 'depth' => 0, 'badge' => null])
<div @class(['hs-step', 'hs-'.$tone, 'hs-branch' => $depth > 0]) @if ($depth) style="--d:{{ min($depth, 4) }}" @endif>
    @if ($depth)<i aria-hidden="true"></i>@endif
    <div class="hs-time">{{ $time }}{{ $by ? ' · '.$by : '' }}</div>
    <div class="hs-name">{{ $name }}@if ($badge)<span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span>@endif</div>
    @if (filled($note))<div class="hs-note">{{ $note }}</div>@endif
    {{ $slot }}
</div>
