{{-- Riwayat bergaya git. items dari App\Support\RecordHistory, atau isi slot dengan x-history-step. --}}
@props(['items' => [], 'title' => 'Riwayat', 'empty' => 'Belum ada riwayat.'])
<div class="table-card iv-card">
    <h3>{{ $title }}{{ $items ? ' ('.count($items).')' : '' }}</h3>
    @if ($items || $slot->hasActualContent())
        <div class="hs">
            @foreach ($items as $item)<x-history-step :time="$item['time']" :name="$item['name']" :by="$item['by']" :note="$item['note']" :tone="$item['tone']" :depth="$item['depth']" :badge="$item['badge']" />@endforeach
            {{ $slot }}
        </div>
    @else
        <p class="iv-text">{{ $empty }}</p>
    @endif
</div>
