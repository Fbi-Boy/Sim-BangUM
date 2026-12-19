{{-- Pencarian dan filter status di seluruh data: $route, $labels, $counts, $placeholder, $create (opsional), $createLabel (opsional) --}}
@php $activeStatus = isset($labels[request('status')]) ? request('status') : null; @endphp
<div class="table-toolbar" style="justify-content:space-between;">
    <div style="display:flex; align-items:center; gap:12px; flex:1; flex-wrap:wrap;">
        <form method="GET" action="{{ route($route) }}" role="search">
            @if($activeStatus)<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
            <label class="tb-search" style="max-width:300px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
            </label>
        </form>
        <div class="chips">
            <a href="{{ route($route, array_filter(['q' => request('q')])) }}" class="chip {{ $activeStatus ? '' : 'on' }}" style="text-decoration:none;">Semua ({{ $totalCount ?? $counts->sum() }})</a>
            @foreach($labels as $key => $label)
                @if($counts->get($key) || $activeStatus === $key)
                    <a href="{{ route($route, array_filter(['status' => $key, 'q' => request('q')])) }}" class="chip {{ $activeStatus === $key ? 'on' : '' }}" style="text-decoration:none;">{{ $label }} ({{ $counts->get($key, 0) }})</a>
                @endif
            @endforeach
        </div>
    </div>
    @isset($create)
    <a href="{{ $create }}" class="btn-open" style="padding:8px 16px; font-size:13px; font-weight:600;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg> {{ $createLabel ?? 'Tambah Surat' }}
    </a>
    @endisset
</div>
