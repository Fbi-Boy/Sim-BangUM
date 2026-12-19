{{-- Kepala halaman selain menu utama: tautan kembali di atas judul, tombol aksi (slot) di kanan.
     :badge="[kelas, teks]" menampilkan status di samping judul. --}}
@props(['title', 'desc' => null, 'back' => null, 'backLabel' => 'Kembali', 'badge' => null])
<div {{ $attributes->class('page-head') }}>
    <div>
        @if ($back)<a href="{{ $back }}" class="ph-back"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>{{ $backLabel }}</a>@endif
        <div class="ph-title"><h2>{{ $title }}</h2>@if ($badge)<span class="badge {{ $badge[0] }}"><span class="dot"></span>{{ $badge[1] }}</span>@endif</div>
        @if ($desc)<p>{{ $desc }}</p>@endif
    </div>
    @if ($slot->hasActualContent())<div class="ph-buttons">{{ $slot }}</div>@endif
</div>
