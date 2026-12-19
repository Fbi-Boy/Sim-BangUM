@extends('layouts.app')
@section('title', 'Jadwal Ruangan')

@section('content')
@php
    use App\Models\Room;
    use App\Support\RoomTimeline;

    $hours = range(RoomTimeline::OPEN_HOUR, RoomTimeline::CLOSE_HOUR - 1);
    $minutes = RoomTimeline::minutes();
    $percent = fn (int $minute): float => round($minute / $minutes * 100, 3);
    $isToday = $day->isToday();
    $now = $isToday && now()->hour >= RoomTimeline::OPEN_HOUR && now()->hour < RoomTimeline::CLOSE_HOUR ? $timeline->minute(now()) : null;
    $legend = ['submitted' => 'Menunggu persetujuan', 'approved' => 'Perlu disiapkan', 'ready' => 'Siap dipakai', 'completed' => 'Selesai'];
    $dayUrl = fn ($date): string => route('admin.fasilitas.schedule.index', array_filter(['date' => $date->toDateString(), 'tab' => $tab === 'semua' ? null : $tab]));
@endphp
<style>
    .rs-bar { display:flex; align-items:center; justify-content:space-between; gap:10px 20px; flex-wrap:wrap; margin-bottom:16px; border-bottom:1px solid var(--border-color); }
    .rs-bar .tt { margin:0; border-bottom:0; }
    .rs-tools { display:flex; align-items:center; gap:10px; padding-bottom:8px; }
    .rs-tools .tb-search { width:220px; }
    .rs-legend { display:flex; gap:8px 18px; flex-wrap:wrap; margin-bottom:14px; font-size:12px; color:var(--text-muted); }
    .rs-legend span { display:inline-flex; align-items:center; gap:7px; }

    /* warna tiap tipe ruangan */
    .rs-card { --zebra:var(--table-header); --tone:#8b5cf6; --fill:#ede4fd; --ink:#3b2a63; margin-bottom:18px; }
    .rs-card[data-type="auditorium"] { --tone:#14b8a6; --fill:#cdf3ee; --ink:#134e48; }
    .rs-card[data-type="reception"] { --tone:#f59e0b; --fill:#fdebc8; --ink:#6b4208; }
    .rs-card[data-type="other"] { --tone:#3b82f6; --fill:#dbe8fe; --ink:#1e3a75; }
    body.dark-mode .rs-card { --zebra:rgba(255,255,255,.03); --fill:rgba(139,92,246,.30); --ink:#ede9fe; }
    body.dark-mode .rs-card[data-type="auditorium"] { --fill:rgba(20,184,166,.28); --ink:#ccfbf1; }
    body.dark-mode .rs-card[data-type="reception"] { --fill:rgba(245,158,11,.26); --ink:#fef3c7; }
    body.dark-mode .rs-card[data-type="other"] { --fill:rgba(59,130,246,.30); --ink:#dbeafe; }

    /* semua jam selalu muat selebar kartu, tanpa geser ke samping */
    .rs-fit { container-type:inline-size; }
    .rs-in { position:relative; }
    .rs-row { display:grid; grid-template-columns:210px minmax(0, 1fr); }
    .rs-name { position:relative; z-index:4; display:flex; flex-direction:column; justify-content:center; padding:6px 16px; background:var(--bg-card); border-right:1px solid var(--border-color); font-size:12.5px; font-weight:600; color:var(--text-main); min-width:0; }
    .rs-name small { font-size:11px; font-weight:400; color:var(--text-muted); }
    .rs-name span, .rs-name small { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .rs-line { position:relative; background:repeating-linear-gradient(90deg, transparent 0 calc(100% / 14), var(--zebra) calc(100% / 14) calc(100% / 7)); }
    .rs-room .rs-name, .rs-room .rs-line { border-top:1px solid var(--border-color); }
    .rs-room .rs-line { min-height:calc(var(--lanes) * 34px + 6px); }

    /* kepala tiap kartu: pilihan tanggal di kiri, jam di kanan */
    .rs-head .rs-name { justify-content:space-between; gap:10px; padding-block:12px 8px; }
    .rs-date { display:flex; align-items:center; gap:6px; }
    .rs-date input { flex:1; min-width:0; height:30px; padding:0 8px; border:1px solid var(--border-color); border-radius:8px; background:var(--bg-card); color:var(--text-main); font-size:11.5px; color-scheme:light; }
    body.dark-mode .rs-date input { color-scheme:dark; }
    .rs-date a { width:24px; height:30px; display:grid; place-items:center; border-radius:7px; color:var(--text-muted); }
    .rs-date a:hover { background:var(--bg-hover); color:var(--accent); }
    .rs-date svg { width:13px; height:13px; }
    .rs-day { font-size:12.5px; font-weight:700; color:var(--text-main); }
    .rs-top { padding:46px 0 8px; }
    .rs-hours { display:grid; grid-template-columns:repeat(14, 1fr); }
    .rs-hours span { justify-self:start; margin-left:2px; padding:4px 7px; border-radius:6px; background:var(--bg-soft); font-size:11px; font-weight:500; color:var(--text-main); }
    .rs-hours small { font-size:inherit; }
    .rs-hours span.on { background:var(--accent); color:#fff; }

    .rs-type .rs-name, .rs-type .rs-line { border-top:1px solid var(--border-color); }
    .rs-type button { display:flex; align-items:center; gap:9px; width:100%; padding:5px 0; border:0; background:none; color:var(--text-main); font-size:13px; font-weight:700; cursor:pointer; text-align:start; }
    .rs-type i { width:11px; height:11px; border-radius:3px; background:var(--tone); flex:none; }
    .rs-type em { font-style:normal; font-size:11px; font-weight:600; padding:1px 7px; border-radius:20px; background:var(--bg-soft); color:var(--text-muted); }
    .rs-type svg { width:14px; height:14px; margin-inline-start:auto; transition:transform .2s; }
    .rs-card.shut .rs-type svg { transform:rotate(180deg); }
    .rs-card.shut .rs-room { display:none; }

    .rs-book { position:absolute; top:calc(var(--lane) * 34px + 6px); height:28px; display:flex; align-items:center; gap:7px; padding:0 8px; margin-right:2px; border-radius:4px; border-left:3px solid var(--tone); background:var(--fill); color:var(--ink); font-size:11.5px; font-weight:600; text-decoration:none; overflow:hidden; transition:filter .15s, box-shadow .15s; }
    .rs-book:hover { filter:saturate(1.35); box-shadow:0 4px 12px rgba(20,30,80,.16); z-index:2; }
    .rs-book:focus-visible { outline:2px solid var(--accent); outline-offset:1px; z-index:2; }
    .rs-book span { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .rs-book.submitted { background:transparent; border:1px dashed var(--tone); border-left:3px solid var(--tone); color:var(--text-main); }
    .rs-book.completed { opacity:.6; }
    .rs-dot { width:7px; height:7px; border-radius:50%; flex:none; background:#9ca3af; }
    .rs-dot.submitted { background:#f59e0b; } .rs-dot.approved { background:#2563eb; } .rs-dot.ready { background:#10b981; }

    /* garis biru: jam sekarang, atau jam yang ditunjuk */
    .rs-mark { position:absolute; left:210px; right:0; top:0; bottom:0; z-index:3; pointer-events:none; }
    .rs-pin { position:absolute; top:44px; bottom:0; width:0; border-left:2px solid #2563eb; }
    .rs-pin::before, .rs-pin::after { content:''; position:absolute; left:-5px; width:8px; height:8px; border-radius:50%; background:#2563eb; }
    .rs-pin::before { top:-3px; } .rs-pin::after { bottom:0; }
    .rs-pin b { position:absolute; left:-1px; bottom:100%; margin-bottom:5px; transform:translateX(var(--shift, -50%)); padding:6px 10px; border-radius:6px; background:#0b0f1a; color:#fff; font-size:11px; font-weight:600; white-space:nowrap; }
    body.dark-mode .rs-pin b { background:#f8fafc; color:#0b0f1a; }
    .rs-none { padding:34px 16px; text-align:center; color:var(--text-muted); font-size:13px; }

    @container (max-width:980px) {
        .rs-row { grid-template-columns:170px minmax(0, 1fr); } .rs-mark { left:170px; }
        .rs-name { padding-inline:12px; } .rs-date { gap:2px; } .rs-date a { width:20px; } .rs-date input { padding:0 5px; font-size:11px; }
        .rs-hours small { display:none; }
        .rs-book { padding:0 6px; gap:5px; font-size:11px; }
    }
    @container (max-width:640px) {
        .rs-row { grid-template-columns:minmax(0, 1fr); } .rs-mark { left:0; top:52px; }
        .rs-name { border-right:0; }
        .rs-head .rs-name { flex-direction:row; align-items:center; height:52px; padding-block:0; border-bottom:1px solid var(--border-color); }
        .rs-date input { flex:none; width:118px; } .rs-date a { width:28px; }
        .rs-room .rs-name { flex-direction:row; justify-content:space-between; align-items:baseline; padding-block:8px 0; }
        .rs-room .rs-line { border-top:0; min-height:calc(var(--lanes) * 34px + 8px); } .rs-type .rs-line { display:none; }
        .rs-hours span { margin-left:0; padding:4px 3px; }
        .rs-book { top:calc(var(--lane) * 34px + 4px); padding:0 4px; } .rs-book .rs-dot { display:none; } .rs-book span { text-overflow:clip; }
    }
    @media (max-width:600px) { .rs-tools { width:100%; } .rs-tools .tb-search { flex:1; width:auto; min-width:0; } }
    @media (prefers-reduced-motion:reduce) { .rs-type svg, .rs-book { transition:none; } }
</style>

<x-page-hero title="Jadwal Ruangan" desc="Pemakaian setiap ruangan dari jam ke jam, dikelompokkan menurut kategori ruangan." icons="room,calendar,clock" />
@include('partials.flash')

<x-stat-cards :cards="[
    ['blue', 'Total Ruangan', $timeline->rows->count(), 'room'],
    ['green', $isToday ? 'Booking Hari Ini' : 'Booking Tanggal Ini', $bookings->count(), 'calendar'],
    $isToday ? ['amber', 'Sedang Dipakai', $inUse, 'clock'] : ['amber', 'Perlu Disiapkan', $bookings->where('status', 'approved')->count(), 'clock'],
    ['red', 'Menunggu Persetujuan', $bookings->where('status', 'submitted')->count(), 'file'],
]" />

<div class="rs-bar">
    <x-table-tabs label="Pilih ruangan" :active="$tab" :keep="['date' => $day->toDateString()]" :tabs="['semua' => ['Semua Ruangan', $timeline->rows->count()], 'terpakai' => ['Terpakai', $usedCount], 'kosong' => ['Kosong', $timeline->rows->count() - $usedCount]]" />
    <div class="rs-tools">
        <label class="tb-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="rsSearch" maxlength="100" autocomplete="off" placeholder="Cari ruangan atau acara..." aria-label="Cari ruangan atau acara">
        </label>
        <x-button :href="route('admin.fasilitas.rooms.create')" size="sm">Tambah Ruangan</x-button>
    </div>
</div>
<div class="rs-legend">@foreach ($legend as $status => $label)<span><i class="rs-dot {{ $status }}"></i>{{ $label }}</span>@endforeach</div>

<div id="rsBoard" data-open="{{ RoomTimeline::OPEN_HOUR * 60 }}" data-minutes="{{ $minutes }}" data-now="{{ $now }}">
@forelse ($groups as $type => $rows)
    <section class="table-card rs-card" data-type="{{ $type }}">
        <div class="rs-fit"><div class="rs-in">
            <div class="rs-row rs-head">
                <div class="rs-name">
                    <div class="rs-date">
                        <input type="date" value="{{ $day->toDateString() }}" aria-label="Pilih tanggal">
                        <a class="rs-go" href="{{ $dayUrl($day->copy()->subDay()) }}" aria-label="Hari sebelumnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 6-6 6 6 6"/></svg></a>
                        <a class="rs-go" href="{{ $dayUrl($day->copy()->addDay()) }}" aria-label="Hari berikutnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg></a>
                    </div>
                    <span class="rs-day">{{ $day->locale('id')->translatedFormat('l, j M Y') }}</span>
                </div>
                <div class="rs-top">
                    <div class="rs-hours">@foreach ($hours as $hour)<span @class(['on' => $now !== null && $hour === now()->hour])>{{ sprintf('%02d', $hour) }}<small>.00</small></span>@endforeach</div>
                </div>
            </div>
            <div class="rs-row rs-type">
                <div class="rs-name"><button type="button" aria-expanded="true"><i></i>{{ Room::TYPE_LABELS[$type] }}<em>{{ $rows->count() }}</em><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 15 6-6 6 6"/></svg></button></div>
                <div class="rs-line"></div>
            </div>
            @foreach ($rows as ['room' => $room, 'lanes' => $lanes, 'bars' => $bars])
                <div class="rs-row rs-room" style="--lanes:{{ $lanes }}">
                    <div class="rs-name"><span title="{{ $room->name }}">{{ $room->name }}</span>@if ($room->status === 'maintenance')<small>Perawatan</small>@endif</div>
                    <div class="rs-line">
                        @foreach ($bars as ['booking' => $booking, 'start' => $start, 'end' => $end, 'lane' => $lane])
                            <a class="rs-book {{ $booking->status }}" href="{{ route('admin.fasilitas.bookings.show', $booking) }}" data-start="{{ $start }}" data-end="{{ $end }}"
                                title="{{ $booking->starts_at->format('H.i') }}–{{ $booking->ends_at->format('H.i') }} · {{ $booking->purpose }} · {{ $booking->requester->name }} · {{ $booking->statusLabel() }}"
                                style="--lane:{{ $lane }}; left:{{ $percent($start) }}%; width:calc({{ $percent($end - $start) }}% - 2px);"><i class="rs-dot {{ $booking->status }}"></i><span>{{ $booking->requester->name }} · {{ $booking->purpose }}</span></a>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <div class="rs-mark" aria-hidden="true"><div class="rs-pin" hidden><b></b></div></div>
        </div></div>
    </section>
@empty
    <div class="table-card"><div class="empty-state"><h3>{{ $timeline->rows->isEmpty() ? 'Belum ada ruangan' : 'Tidak ada ruangan' }}</h3><p>{{ $timeline->rows->isEmpty() ? 'Tambahkan ruangan lebih dulu.' : ($tab === 'kosong' ? 'Semua ruangan terpakai pada tanggal ini.' : 'Belum ada ruangan yang dipakai pada tanggal ini.') }}</p></div></div>
@endforelse
    <div class="table-card rs-none" id="rsNone" hidden>Tidak ada ruangan atau acara yang cocok.</div>
</div>

<script>
(function () {
    var board = document.getElementById('rsBoard');
    if (!board) return;
    var open = +board.dataset.open, total = +board.dataset.minutes, now = board.dataset.now === '' ? null : +board.dataset.now;
    var cards = [].slice.call(board.querySelectorAll('.rs-card'));

    function clock(minute) {
        var all = open + minute;
        return ('0' + Math.floor(all / 60)).slice(-2) + '.' + ('0' + all % 60).slice(-2);
    }
    function bars(card) { return [].slice.call(card.querySelectorAll('.rs-room:not([hidden]) .rs-book:not(.submitted)')); }
    function used(card, minute) { return bars(card).filter(function (b) { return +b.dataset.start <= minute && +b.dataset.end > minute; }).length; }
    function pin(card, minute) {
        var el = card.querySelector('.rs-pin');
        el.hidden = minute === null;
        if (minute === null) return;
        el.style.left = minute / total * 100 + '%';
        var width = el.parentNode.offsetWidth, x = minute / total * width;
        el.style.setProperty('--shift', x < 64 ? '-8px' : (x > width - 64 ? 'calc(-100% + 8px)' : '-50%'));
        el.firstChild.textContent = clock(minute) + ' · ' + used(card, minute) + ' dipakai';
    }
    /* hari ini: jam sekarang. Hari lain: jam yang paling ramai. */
    function rest(card) {
        if (now !== null) { pin(card, now); return; }
        var best = null, most = 0;
        bars(card).forEach(function (b) { var n = used(card, +b.dataset.start); if (n > most) { most = n; best = +b.dataset.start; } });
        pin(card, best);
    }

    cards.forEach(function (card) {
        rest(card);
        var area = card.querySelector('.rs-mark');
        function follow(e) {
            var box = area.getBoundingClientRect(), x = (e.clientX - box.left) / box.width;
            if (x < 0 || x > 1 || e.target.closest('.rs-name')) { rest(card); return; }
            pin(card, Math.min(total - 1, Math.round(x * total / 15) * 15));
        }
        card.addEventListener('mousemove', follow);
        card.addEventListener('mouseleave', function () { rest(card); });
        card.querySelector('.rs-type button').addEventListener('click', function () {
            var shut = card.classList.toggle('shut');
            this.setAttribute('aria-expanded', shut ? 'false' : 'true');
        });
        card.querySelector('.rs-date input').addEventListener('change', function () {
            if (!this.value) return;
            var url = new URL(location.href);
            url.searchParams.set('date', this.value);
            navigateTo(url.href, true, true);
        });
        card.querySelectorAll('.rs-go').forEach(function (a) {
            a.addEventListener('click', function (e) {
                if (e.ctrlKey || e.metaKey || e.shiftKey) return;
                e.preventDefault();
                navigateTo(a.href, true, true);
            });
        });
    });

    document.getElementById('rsSearch').addEventListener('input', function () {
        var term = this.value.trim().toLowerCase(), any = false;
        cards.forEach(function (card) {
            var shown = 0;
            card.querySelectorAll('.rs-room').forEach(function (row) {
                var text = row.textContent.toLowerCase();
                row.hidden = term !== '' && text.indexOf(term) === -1;
                if (!row.hidden) shown++;
            });
            card.hidden = shown === 0;
            if (shown) { any = true; rest(card); }
        });
        document.getElementById('rsNone').hidden = any || !cards.length;
    });
})();
</script>
@endsection
