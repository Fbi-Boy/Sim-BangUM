{{-- Daftar lampiran. url, remove, dan note berupa fungsi yang menerima dokumen; tanpa title hanya daftarnya yang tampil. --}}
@props(['documents', 'url', 'title' => null, 'remove' => null, 'note' => null, 'empty' => 'Tidak ada lampiran.'])
@if ($title)<div class="table-card iv-card"><h3>{{ $title }} ({{ $documents->count() }})</h3>@endif
@if ($documents->isNotEmpty())
    <div {{ $attributes->class('at-list') }}>
        @foreach ($documents as $doc)
            @php $isPdf = str_ends_with(mb_strtolower($doc->original_filename), '.pdf'); $delete = $remove ? $remove($doc) : null; @endphp
            <div class="at-item">
                <span @class(['at-ico', 'pdf' => $isPdf]) aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg></span>
                <span class="at-text"><b title="{{ $doc->original_filename }}">{{ $doc->original_filename }}</b><small>{{ $doc->humanSize() }} · {{ $doc->created_at?->format('d-m-Y') }}{{ $note && $note($doc) ? ' · '.$note($doc) : '' }}</small></span>
                <x-button :href="$url($doc)" size="xs">Unduh</x-button>
                @if ($delete)<form method="POST" action="{{ $delete }}" style="margin:0;" onsubmit="return confirm('Hapus lampiran ini?')">@csrf @method('DELETE')<x-button type="submit" variant="danger-soft" size="xs">Hapus</x-button></form>@endif
            </div>
        @endforeach
    </div>
@else
    <p class="iv-text">{{ $empty }}</p>
@endif
@if ($title)</div>@endif
