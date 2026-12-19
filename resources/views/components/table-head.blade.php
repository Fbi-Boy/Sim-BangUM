@props([
    'title',
    'placeholder' => 'Cari...',
    'search'      => true,
    'labels'      => [],        // pilihan filter: kode => nama
    'counts'      => [],        // jumlah data per kode (opsional)
    'total'       => null,      // jumlah untuk pilihan "Semua"
    'param'       => 'status',  // nama parameter filter di URL
    'default'     => null,      // kode yang dipakai saat URL kosong. Kalau diisi, "Semua" harus ada di labels
    'fields'      => [],        // nama isian tambahan di slot "filter"
    'filterLabel' => null,      // tulisan di tombol filter, misalnya periode yang sedang tampil
    'download'    => true,      // matikan kalau slot sudah punya tombol unduh sendiri
    'print'       => true,      // matikan kalau slot sudah punya tombol cetak sendiri
])

{{--
    Bagian 1 dari tabel: filter dan pencarian di kiri, tombol Unduh, Cetak, dan aksi halaman (slot) di kanan.
    Unduh dan Cetak mengambil semua halaman data sesuai filter yang aktif (lihat public/js/app.js).
    "title" tidak ditampilkan, hanya dipakai sebagai nama file unduhan dan judul cetakan.
    Pakai sebagai isi pertama .table-card, lalu .table-wrap (bagian 2) dan <x-pagination> (bagian 3).
    Pencarian dan filter berlaku untuk seluruh data (dikirim ke server lewat ?q= dan ?status=).

    <x-table-head title="Daftar Surat" :labels="$labels" :counts="$counts" placeholder="Cari perihal...">
        <x-button :href="route('...')">Tambah Surat</x-button>
    </x-table-head>
--}}
@php
    $labels = collect($labels);
    $counts = collect($counts);
    $query = collect(request()->query())->filter(fn ($value) => is_scalar($value) && $value !== '')->except(['page', 'edit', 'report', 'export']);
    $asked = $query->get($param);
    $active = $labels->has($asked) ? $asked : $default;
    $url = fn (array $set): string => url()->current().(($next = $query->except(array_keys($set))->merge(array_filter($set))->all()) ? '?'.http_build_query($next) : '');
    $hasFields = isset($filter) && $filter->hasActualContent();
    $fieldsUsed = $query->only($fields)->isNotEmpty();
    $isFiltered = ($active !== null && $active !== $default) || $fieldsUsed;
    $activeLabel = $active !== null ? $labels->get($active) : null;
@endphp

<div class="th" role="group" aria-label="{{ $title }}" data-title="{{ $title }}">
    <div class="th-top">
        <div class="th-tools">
            @if ($labels->isNotEmpty() || $hasFields)
                <details class="th-filter">
                    <summary class="{{ $isFiltered ? 'on' : '' }}" aria-label="Filter">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5h18l-7 8v6l-4 2v-8z"/></svg>
                        <span>{{ $activeLabel ?? $filterLabel ?? 'Filter' }}</span>
                    </summary>
                    <div class="th-menu">
                        @if ($labels->isNotEmpty())
                            @if ($default === null)
                                <a href="{{ $url([$param => null]) }}" class="{{ $active === null ? 'on' : '' }}"><span>Semua</span>@if ($total !== null || $counts->isNotEmpty())<b>{{ $total ?? $counts->sum() }}</b>@endif</a>
                            @endif
                            @foreach ($labels as $key => $label)
                                <a href="{{ $url([$param => (string) $key]) }}" class="{{ (string) $active === (string) $key ? 'on' : '' }}"><span>{{ $label }}</span>@if ($counts->isNotEmpty())<b>{{ $counts->get($key, 0) }}</b>@endif</a>
                            @endforeach
                        @endif
                        @if ($hasFields)
                            <form method="GET" action="{{ url()->current() }}">
                                @foreach ($query->except($fields) as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                                {{ $filter }}
                                <x-button type="submit" size="sm" block>Terapkan</x-button>
                                @if ($fieldsUsed)<a class="th-reset" href="{{ $url(array_fill_keys($fields, null)) }}">Hapus filter</a>@endif
                            </form>
                        @endif
                    </div>
                </details>
            @endif
            @if ($search)
                <form method="GET" action="{{ url()->current() }}" role="search" class="th-search">
                    @foreach ($query->except('q') as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                    <label class="tb-search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                        <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
                    </label>
                </form>
            @endif
        </div>
        @if ($download || $print || $slot->hasActualContent())
            <div class="th-actions">
                @if ($download)
                    <x-button variant="secondary" data-table-export="csv" title="Unduh semua data sesuai filter, bisa dibuka di Excel">
                        <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg></x-slot:icon>
                        Unduh
                    </x-button>
                @endif
                @if ($print)
                    <x-button variant="secondary" data-table-export="print" title="Cetak semua data sesuai filter">
                        <x-slot:icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 9V3h10v6M7 18H4v-7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7h-3M7 14h10v7H7z"/></svg></x-slot:icon>
                        Cetak
                    </x-button>
                @endif
                {{ $slot }}
            </div>
        @endif
    </div>
</div>
