<div style="padding:8px 0; border-top:1px solid var(--border-color);">
    <div style="display:flex; justify-content:space-between;"><span>{{ $child->toUser->name ?? '-' }}</span><span class="badge badge-{{ $child->statusTone() }}"><span class="dot"></span>{{ $child->statusLabel() }}</span></div>
    @foreach($child->updates->where('status', 'submitted') as $update)
        <div style="color:var(--text-muted); margin-top:4px;">{{ $update->progress_note }}</div>
        @include('pejabat.reviews._files')
    @endforeach
    @foreach($child->children as $grandchild)
        <div style="margin-left:16px;">@include('pejabat.reviews._child', ['child' => $grandchild])</div>
    @endforeach
</div>
