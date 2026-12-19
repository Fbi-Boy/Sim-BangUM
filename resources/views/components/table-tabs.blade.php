@props([
    'tabs',           // kode => [nama, jumlah (boleh null)]
    'active',         // kode yang sedang dibuka, sudah diperiksa halaman pemakai
    'label' => 'Pilih tabel',
    'keep' => [],     // isian URL lain yang ikut terbawa saat pindah, misalnya tanggal
])

{{--
    Menu di atas tabel untuk halaman yang punya lebih dari satu tabel. Tabel yang tampil ditentukan ?tab= di URL,
    sehingga pencarian, filter, dan nomor halaman selalu milik tabel yang sedang dibuka.
--}}
<nav class="tt" aria-label="{{ $label }}">
    @foreach ($tabs as $key => [$name, $count])
        <a href="{{ request()->url() }}?{{ http_build_query([...$keep, 'tab' => $key]) }}" @class(['on' => $key === $active]) @if ($key === $active) aria-current="page" @endif><span data-translate>{{ $name }}</span>@if ($count !== null)<b data-convert="digit">{{ number_format($count, 0, ',', '.') }}</b>@endif</a>
    @endforeach
</nav>
