@extends('layouts.app')
@section('title', 'Inbox Persetujuan')

@section('content')
@php
    /* ============ KONFIGURASI KATEGORI ============ */
    $icon = [
        'event'   => '<rect x="3" y="4" width="18" height="18" rx="2.5"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'cash'    => '<rect x="2" y="6" width="20" height="13" rx="2.5"/><circle cx="12" cy="12.5" r="2.6"/>',
        'asset'   => '<path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
        'vehicle' => '<path d="M5 17h14M5 17a2 2 0 1 0 4 0M15 17a2 2 0 1 0 4 0M3 17V9l2-4h11l3 4h2v8"/>',
        'room'    => '<path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>',
        'atk'     => '<path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 12h6M9 16h4"/>',
        'travel'  => '<path d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>',
    ];

    $range = fn($from, $to) => $from->format('d/m/Y H:i').' – '.($from->isSameDay($to) ? $to->format('H:i') : $to->format('d/m/Y H:i'));

    $sections = [
        ['key' => 'asset-loan',      'label' => 'Peminjaman Aset',   'ico' => 'asset',   'badge' => 'badge-info',    'items' => $asset_loans,       'title' => fn($i) => $i->asset->name,                          'sub' => fn($i) => $range($i->starts_at, $i->expected_return_at).' · '.$i->purpose],
        ['key' => 'vehicle-request', 'label' => 'Kendaraan Dinas',   'ico' => 'vehicle', 'badge' => 'badge-warning', 'items' => $vehicle_requests,  'title' => fn($i) => $i->destination,                         'sub' => fn($i) => $range($i->starts_at, $i->ends_at).' · '.$i->passenger_count.' orang · '.$i->purpose],
        ['key' => 'room-booking',    'label' => 'Booking Ruangan',   'ico' => 'room',    'badge' => 'badge-success', 'items' => $room_bookings,     'title' => fn($i) => $i->room->name,                           'sub' => fn($i) => $range($i->starts_at, $i->ends_at).' · '.$i->attendee_count.' dari kapasitas '.$i->room->capacity.' orang · '.$i->purpose.($i->needs ? ' · kebutuhan: '.$i->needs : '').(($c = $i->conflict()) ? ' · BENTROK dengan '.$c->booking_number : '')],
        ['key' => 'stock-request',   'label' => 'Permintaan ATK',    'ico' => 'atk',     'badge' => 'badge-danger',  'items' => $stock_requests,    'title' => fn($i) => $i->purpose,                              'sub' => fn($i) => $i->items->map(fn($it) => ($it->supplyItem->name ?? '-').' '.(float) $it->requested_quantity.' '.($it->supplyItem->unit ?? '').' (stok '.(float) ($it->supplyItem->current_stock ?? 0).')')->join(', ')],
        ['key' => 'vehicle-expense', 'label' => 'Biaya Kendaraan', 'ico' => 'vehicle', 'badge' => 'badge-info', 'items' => $vehicle_expenses, 'title' => fn($i) => \App\Models\VehicleExpense::TYPE_LABELS[$i->type].' '.\App\Models\VehicleExpense::rupiah($i->cost), 'sub' => fn($i) => $i->vehicle->license_plate.' · '.$i->spent_on->format('d/m/Y').' · '.$i->vendor.($i->receipt_number ? ' no. '.$i->receipt_number : '').' · '.($i->type === 'fuel' ? $i->fuel_type.' '.$i->liters.' L' : $i->description).($i->no_receipt_reason ? ' · Tanpa struk: '.$i->no_receipt_reason : '').' · diperiksa '.($i->verifier->name ?? '-')],
        ['key' => 'cash-request', 'label' => 'Pengajuan Uang', 'ico' => 'cash', 'badge' => 'badge-success', 'items' => $cash_requests, 'title' => fn($i) => \App\Models\CashRequest::KIND_LABELS[$i->kind].' '.\App\Models\VehicleExpense::rupiah($i->amount), 'sub' => fn($i) => $i->purpose.' · dasar: '.$i->basis.($i->needed_on ? ' · dibutuhkan '.$i->needed_on->format('d/m/Y') : '').(($open = $open_advances[$i->requester_user_id] ?? 0) ? ' · masih punya '.$open.' panjar yang belum selesai LPJ' : '')],
        ['key' => 'event', 'label' => 'Kegiatan', 'ico' => 'event', 'badge' => 'badge-info', 'items' => $events, 'title' => fn($i) => $i->title, 'sub' => fn($i) => \App\Models\Event::TYPE_LABELS[$i->event_type].' · '.$range($i->starts_at, $i->ends_at).' · '.$i->place().' · '.$i->attendee_count.' orang'.($i->leader ? ' · dipimpin/dihadiri '.$i->leader : '').($i->basis ? ' · dasar: '.$i->basis : '')],
        ['key' => 'travel-request',  'label' => 'Perjalanan Dinas',  'ico' => 'travel',  'badge' => 'badge-muted',   'items' => $travel_requests,   'title' => fn($i) => $i->place().' '.\App\Models\VehicleExpense::rupiah($i->total()), 'sub' => fn($i) => $range($i->departure_at, $i->return_at).' · '.$i->participants->pluck('participant_name')->join(', ').' · '.$i->purpose.' · dasar: '.$i->basis.' · '.$i->transportLabel().collect($i->componentTotals())->filter()->map(fn($v, $k) => ' · '.mb_strtolower(\App\Support\TravelCost::COMPONENTS[$k]).' '.\App\Models\VehicleExpense::rupiah($v))->join('').' · diperiksa '.($i->verifier->name ?? '-')],
    ];

    $initials = fn($name) => mb_strtoupper(collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn($w) => mb_substr($w, 0, 1))->join(''));

    /* ============ GABUNGKAN SEMUA JENIS JADI SATU DAFTAR (terbaru di atas) ============ */
    $rows = collect();
    foreach ($sections as $s) {
        foreach ($s['items'] as $item) {
            $rows->push([
                'cat'     => $s['key'],
                'label'   => $s['label'],
                'badge'   => $s['badge'],
                'ico'     => $s['ico'],
                'id'      => $item->id,
                'item'    => $item,
                'title'   => $s['title']($item),
                'sub'     => $s['sub']($item),
                'by'      => $item->requester->name,
                'created' => $item->created_at,
                'past'    => (bool) ($item->starts_at ?? $item->departure_at ?? null)?->isPast(),
                'own'     => \App\Support\RequestApproval::isInvolved($item, auth()->user()),
                'url'     => route('pejabat.approvals.decide', [$s['key'], $item->id]),
            ]);
        }
    }
    $rows  = $rows->sortBy([['created', 'desc'], ['id', 'desc']])->values();
    $total = $rows->count();
    $today = $rows->filter(fn($r) => $r['created']->isToday())->count();
    $late  = $rows->filter(fn($r) => $r['created']->lt(now()->subDays(3)))->count();

    $tab = request('tab') === 'riwayat' ? 'riwayat' : 'menunggu';

    /* Filter jenis dan pencarian berlaku untuk semua pengajuan, baru dibagi per halaman. */
    $catCounts = $rows->countBy('cat');
    $catLabels = collect($sections)->reject(fn($s) => $s['key'] === 'cash-request' && ! \App\Support\RequestApproval::canDecide('cash-request', auth()->user()))->pluck('label', 'key');
    $term      = is_string(request('q')) ? mb_strtolower(trim(request('q'))) : '';
    $category  = is_string(request('status')) && $catLabels->has(request('status')) ? request('status') : null;
    $found     = $rows
        ->when($category, fn($list) => $list->where('cat', $category))
        ->when($term !== '', fn($list) => $list->filter(fn($r) => str_contains(mb_strtolower($r['label'].' '.$r['title'].' '.$r['sub'].' '.$r['by']), $term)))
        ->paginateSimbu();
@endphp

<style>
    /* Gaya khusus halaman ini (modal & tombol keputusan). Selebihnya memakai UI kit. */
    .alert-box { display: flex; align-items: flex-start; gap: 10px; padding: 12px 16px; border-radius: 12px; font-size: 13px; margin-bottom: 16px; }
    .alert-box.ok  { background: rgba(16,185,129,.13); color: #059669; }
    .alert-box.err { background: rgba(239,68,68,.13);  color: #dc2626; }
    body.dark-mode .alert-box.ok  { color: #34d399; }
    body.dark-mode .alert-box.err { color: #f87171; }

    .cat-ico { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; flex-shrink: 0; background: var(--accent-soft, #eef3ff); color: var(--accent, #2563eb); }
    .cat-ico svg { width: 17px; height: 17px; }
    .cell-cat { display: flex; align-items: center; gap: 10px; }

    .age { display: inline-flex; flex-direction: column; gap: 2px; white-space: nowrap; }
    .age b { font-weight: 500; font-size: 13px; }
    .age span { font-size: 11px; color: var(--text-muted); }
    .age.late b, .age.late span { color: #dc2626; font-weight: 600; }
    body.dark-mode .age.late b, body.dark-mode .age.late span { color: #f87171; }

    .decide { display: inline-flex; gap: 8px; }
    .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 10px; border: 1px solid transparent; font-size: 12.5px; font-weight: 600; font-family: inherit; cursor: pointer; transition: background .2s, color .2s, border-color .2s; }
    .btn-act svg { width: 14px; height: 14px; }
    .btn-act.approve { background: rgba(16,185,129,.13); color: #059669; }
    .btn-act.approve:hover { background: #10b981; color: #fff; }
    .btn-act.reject { background: transparent; color: #dc2626; border-color: rgba(239,68,68,.35); }
    .btn-act.reject:hover { background: #ef4444; color: #fff; border-color: #ef4444; }
    body.dark-mode .btn-act.approve { color: #34d399; }
    body.dark-mode .btn-act.reject { color: #f87171; }

    .modal-ov { position: fixed; inset: 0; z-index: 200; background: rgba(15,23,42,.55); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; padding: 20px; }
    .modal-ov.open { display: flex; }
    .modal-box { width: 100%; max-width: 440px; background: var(--bg-card); border-radius: 20px; padding: 24px; box-shadow: var(--shadow-pop); animation: pop .2s ease; }
    @keyframes pop { from { transform: translateY(10px) scale(.97); opacity: 0; } to { transform: none; opacity: 1; } }
    .m-top { display: flex; align-items: center; gap: 14px; margin-bottom: 16px; }
    .m-top .m-ico { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; color: #fff; flex-shrink: 0; }
    .m-top .m-ico svg { width: 22px; height: 22px; }
    .m-top h3 { font-size: 16px; color: var(--text-main); }
    .m-top p { font-size: 12.5px; color: var(--text-muted); margin-top: 2px; }
    .m-summary { padding: 12px 14px; border-radius: 12px; background: var(--bg-soft, #f3f6fd); font-size: 13px; line-height: 1.5; margin-bottom: 14px; color: var(--text-main); }
    .m-summary small { display: block; font-size: 11.5px; color: var(--text-muted); margin-top: 2px; }
    .m-label { display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 6px; color: var(--text-main); }
    .m-label em { font-style: normal; font-weight: 400; color: var(--text-muted); }
    .m-text { width: 100%; min-height: 92px; max-width: none; resize: vertical; padding: 11px 13px; border-radius: 12px; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-main); font: inherit; font-size: 13px; outline: none; transition: border-color .2s, box-shadow .2s; }
    .m-text:focus { border-color: #3b82f6; box-shadow: 0 0 0 4px rgba(59,130,246,.14); }
    .m-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }
    .m-btn { padding: 9px 18px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-main); font-size: 12.5px; font-weight: 500; cursor: pointer; font-family: inherit; }
    .m-btn.primary { background: #10b981; border-color: #10b981; color: #fff; font-weight: 600; }
    .m-btn.primary.danger { background: #ef4444; border-color: #ef4444; }

    button:focus-visible, a:focus-visible { outline: 2px solid #3b82f6; outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) { .modal-box { animation: none !important; } }
    @media (max-width: 720px) { .decide { flex-direction: column; } }
</style>

<x-page-hero title="Inbox Persetujuan" desc="Tinjau pengajuan yang menunggu keputusan Anda. Pengajuan terbaru ditampilkan paling atas." icons="file,check,clock" />

@if(session('success') || session('status'))
    <div class="alert-box ok" role="status">{{ session('success') ?? session('status') }}</div>
@endif
@if(session('error'))
    <div class="alert-box err" role="alert">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert-box err" role="alert">{{ $errors->first() }}</div>
@endif

<!-- STATISTIK -->
<x-stat-cards :cards="[
    ['blue', 'Menunggu Keputusan', $total, 'clock'],
    ['green', 'Masuk Hari Ini', $today, 'mail'],
    ['red', 'Lebih dari 3 Hari', $late, 'cross'],
]" />

<!-- TABEL -->
<x-table-tabs :active="$tab" :tabs="['menunggu' => ['Menunggu Keputusan', $total], 'riwayat' => ['Keputusan Anda', $decisionCounts->sum()]]" />
@if($tab === 'menunggu')
<div class="table-card">
    <x-table-head title="Daftar Pengajuan" :labels="$catLabels" :counts="$catCounts" placeholder="Cari ringkasan atau nama pemohon..." />

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Ringkasan</th>
                    <th>Pemohon</th>
                    <th>Diajukan</th>
                    <th class="col-action">Keputusan</th>
                </tr>
            </thead>
            <tbody id="apBody">
                @foreach($found as $r)
                    @php $isLate = $r['created']->lt(now()->subDays(3)); @endphp
                    <tr>
                        <td>
                            <div class="cell-cat">
                                <span class="cat-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon[$r['ico']] !!}</svg></span>
                                <span class="badge {{ $r['badge'] }}">{{ $r['label'] }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="cell-main">
                                <span class="cell-title">{{ $r['title'] }}</span>
                                <span class="cell-sub">{{ $r['sub'] }}</span>
                                @if($r['past'])<span class="cell-sub" style="color:#dc2626; font-weight:600;">Jadwal sudah lewat</span>@endif
                                @include('partials.request-documents', ['item' => $r['item']])
                            </div>
                        </td>
                        <td>
                            <div class="person">
                                <span class="avatar-sm">{{ $initials($r['by']) }}</span>
                                <span>{{ $r['by'] }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="age {{ $isLate ? 'late' : '' }}">
                                <b>{{ $r['created']->locale('id')->translatedFormat('j M Y') }}</b>
                                <span>{{ $r['created']->locale('id')->diffForHumans() }}</span>
                            </div>
                        </td>
                        <td class="col-action">
                            @if($r['own'])
                                <span class="cell-sub">Anda buat atau periksa sendiri</span>
                            @else
                            <div class="decide">
                                <button type="button" class="btn-act approve" data-decision="approve" data-url="{{ $r['url'] }}" data-title="{{ $r['title'] }}" data-by="{{ $r['by'] }}" data-label="{{ $r['label'] }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>Setujui
                                </button>
                                <button type="button" class="btn-act reject" data-decision="reject" data-url="{{ $r['url'] }}" data-title="{{ $r['title'] }}" data-by="{{ $r['by'] }}" data-label="{{ $r['label'] }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6L6 18"/></svg>Tolak
                                </button>
                            </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="empty-state" id="apEmpty" @if($found->count()) hidden @endif>
        <div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
        <h3 id="apEmptyTitle">{{ $total ? 'Tidak ada hasil' : 'Semua sudah diputuskan' }}</h3>
        <p id="apEmptyText">{{ $total ? 'Ubah kata kunci atau pilih kategori lain.' : 'Belum ada pengajuan baru yang menunggu persetujuan Anda.' }}</p>
    </div>

    <x-pagination :paginator="$found" item-label="pengajuan" />
</div>

@else
    @php $typeLabels = collect($sections)->mapWithKeys(fn($s) => [\App\Support\RequestApproval::TYPES[$s['key']] => $s['label']]); @endphp
    <div class="table-card">
        <x-table-head title="Riwayat Keputusan Anda" :labels="['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan']" :counts="$decisionCounts" :search="false" />
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Pengajuan</th><th>Pemohon</th><th>Keputusan</th><th>Catatan</th><th>Waktu</th></tr></thead>
                <tbody>
                @forelse($history as $h)
                    <tr>
                        <td><div class="cell-main"><span class="cell-title">{{ $typeLabels[$h->subject_type] ?? '-' }}</span><span class="cell-sub">{{ $h->subject?->loan_number ?? $h->subject?->booking_number ?? $h->subject?->request_number ?? $h->subject?->event_number ?? $h->subject?->vehicle?->license_plate ?? '-' }}</span></div></td>
                        <td>{{ $h->subject?->requester?->name ?? '-' }}</td>
                        <td><span class="badge badge-{{ $h->decision === 'approved' ? 'success' : 'danger' }}"><span class="dot"></span>{{ ['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'][$h->decision] ?? $h->decision }}</span></td>
                        <td>{{ $h->note ?: '-' }}</td>
                        <td>{{ $h->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><h3>Belum ada keputusan</h3><p>Pengajuan yang Anda setujui atau tolak muncul di sini.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$history" item-label="keputusan" />
    </div>
@endif

<!-- MODAL KEPUTUSAN -->
<div class="modal-ov" id="apModal" role="dialog" aria-modal="true" aria-labelledby="apMTitle">
    <form class="modal-box" id="apForm" method="POST" action="">
        @csrf
        <input type="hidden" name="decision" id="apDecision">
        <div class="m-top">
            <div class="m-ico" id="apMIco"></div>
            <div><h3 id="apMTitle"></h3><p id="apMSub"></p></div>
        </div>
        <div class="m-summary" id="apMSummary"></div>
        <label class="m-label" for="apNote" id="apMLabel"></label>
        <textarea class="m-text" name="note" id="apNote" maxlength="500"></textarea>
        <div class="m-actions">
            <button type="button" class="m-btn" id="apCancel">Batal</button>
            <button type="submit" class="m-btn primary" id="apSubmit"></button>
        </div>
    </form>
</div>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };

    /* ---------- modal keputusan ---------- */
    var okIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>';
    var noIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6L6 18"/></svg>';
    var lastBtn = null;

    function openModal(btn) {
        lastBtn = btn;
        var approve = btn.getAttribute('data-decision') === 'approve';
        $('apForm').setAttribute('action', btn.getAttribute('data-url'));
        $('apDecision').value = btn.getAttribute('data-decision');
        $('apMIco').style.background = approve ? '#10b981' : '#ef4444';
        $('apMIco').innerHTML = approve ? okIcon : noIcon;
        $('apMTitle').textContent = approve ? 'Setujui pengajuan' : 'Tolak pengajuan';
        $('apMSub').textContent = btn.getAttribute('data-label');
        $('apMSummary').innerHTML = '';
        var b = document.createElement('b'); b.textContent = btn.getAttribute('data-title');
        var s = document.createElement('small'); s.textContent = 'Diajukan oleh ' + btn.getAttribute('data-by');
        $('apMSummary').appendChild(b); $('apMSummary').appendChild(s);

        var note = $('apNote');
        note.value = '';
        note.required = !approve;
        note.placeholder = approve ? 'Tambahkan catatan jika perlu' : 'Tulis alasan penolakan';
        $('apMLabel').innerHTML = approve ? 'Catatan <em>(opsional)</em>' : 'Alasan penolakan <em>(wajib diisi)</em>';
        $('apSubmit').textContent = approve ? 'Setujui' : 'Tolak';
        $('apSubmit').classList.toggle('danger', !approve);

        $('apModal').classList.add('open');
        setTimeout(function () { note.focus(); }, 30);
    }
    function closeModal() {
        $('apModal').classList.remove('open');
        if (lastBtn) lastBtn.focus();
    }

    if ($('apBody')) $('apBody').closest('.table-card').addEventListener('click', function (e) {
        var b = e.target.closest('.btn-act'); if (b) openModal(b);
    });
    $('apCancel').addEventListener('click', closeModal);
    $('apModal').addEventListener('click', function (e) { if (e.target === this) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

    /* cegah klik ganda saat kirim */
    $('apForm').addEventListener('submit', function () {
        var s = $('apSubmit'); s.disabled = true; s.textContent = 'Memproses...';
    });
})();
</script>
@endsection
