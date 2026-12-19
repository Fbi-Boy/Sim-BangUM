{{-- Data berlabel: label kecil di atas isi. Baris tanpa isi dilewati, isi yang panjang memakai lebar penuh. --}}
@props(['rows' => []])
<dl {{ $attributes->class('iv-rows') }}>
    @foreach ($rows as $label => $value)
        @if (filled($value))<div @class(['iv-row', 'wide' => mb_strlen((string) $value) > 70])><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
    @endforeach
    {{ $slot }}
</dl>
