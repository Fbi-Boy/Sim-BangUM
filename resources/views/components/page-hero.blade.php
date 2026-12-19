@props([
    'title',
    'desc'  => '',
    'icons' => 'file,send,check',   // tiga nama ikon dari RoleDashboard::ICONS: kiri, tengah (utama), kanan
])

{{--
    Kepala halaman menu (gambar diam, tanpa animasi). Gayanya ada di layouts/ui.blade.php.

    <x-page-hero title="Surat Masuk" desc="Kelola surat masuk." icons="mail,archive,send">
        <x-button :href="route('...')">Tambah</x-button>          (slot utama = tombol)
    </x-page-hero>

    Slot lain: "badge" (angka penting), "description" (keterangan dinamis), "art" (gambar sendiri, 360 x 130).
--}}
@php
    [$left, $main, $right] = array_map(
        fn (string $name): string => \App\Support\RoleDashboard::ICONS[trim($name)] ?? \App\Support\RoleDashboard::ICONS['file'],
        array_pad(explode(',', $icons), 3, 'file'),
    );
    $hasActions = $slot->hasActualContent();
    $hasBadge = isset($badge) && $badge->hasActualContent();
@endphp

<section {{ $attributes->class('page-hero') }}>
    <div class="ph-text">
        @if ($hasBadge && ! $hasActions)<span class="ph-pill"><i></i><span>{{ $badge }}</span></span>@endif
        <h2 data-translate>{{ $title }}</h2>
        @isset($description)<p>{{ $description }}</p>@else<p data-translate>{{ $desc }}</p>@endisset
        @if ($hasActions)
            <div class="ph-actions">
                {{ $slot }}
                @if ($hasBadge)<span class="ph-pill"><i></i><span>{{ $badge }}</span></span>@endif
            </div>
        @endif
    </div>

    <div class="ph-scene" aria-hidden="true">
        @isset($art)
            {{ $art }}
        @else
            <svg viewBox="0 0 360 130" fill="none">
                <path d="M46 92 C 100 92, 92 40, 180 62 S 268 92, 314 40" stroke="rgba(255,255,255,.16)" stroke-width="14" stroke-linecap="round"/>
                <path d="M46 92 C 100 92, 92 40, 180 62 S 268 92, 314 40" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-dasharray="2 9"/>
                <rect x="18" y="64" width="54" height="54" rx="16" fill="#3f6ee8" stroke="rgba(255,255,255,.55)" stroke-width="1.5"/>
                <svg x="32" y="78" width="26" height="26" viewBox="0 0 24 24" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $left !!}</svg>
                <rect x="288" y="12" width="54" height="54" rx="16" fill="#4f9cf3" stroke="rgba(255,255,255,.55)" stroke-width="1.5"/>
                <svg x="302" y="26" width="26" height="26" viewBox="0 0 24 24" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $right !!}</svg>
                <rect x="113" y="23" width="142" height="92" rx="18" fill="rgba(10,20,70,.22)"/>
                <rect x="109" y="17" width="142" height="92" rx="18" fill="#fff"/>
                <rect x="123" y="31" width="46" height="46" rx="13" fill="#e6eeff"/>
                <svg x="133" y="41" width="26" height="26" viewBox="0 0 24 24" stroke="#2150d8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $main !!}</svg>
                <path d="M181 43h50M181 56h36" stroke="#cbd7ee" stroke-width="7" stroke-linecap="round"/>
                <path d="M127 92h108" stroke="#e8eefb" stroke-width="7" stroke-linecap="round"/>
                <path d="M127 92h66" stroke="#3aa0f5" stroke-width="7" stroke-linecap="round"/>
                <circle cx="251" cy="20" r="8" fill="#fbbf24" stroke="#fff" stroke-width="3"/>
            </svg>
        @endisset
    </div>
</section>
