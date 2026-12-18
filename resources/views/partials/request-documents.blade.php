@foreach($item->documents as $doc)
    <a href="{{ route('requests.documents.download', $doc) }}" title="{{ $doc->original_filename }}" style="display:flex; align-items:center; gap:5px; width:fit-content; max-width:220px; margin-top:4px; font-size:11.5px; font-weight:600; color:var(--accent); text-decoration:none;">
        <svg width="13" height="13" style="flex:none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.4 11.1l-9.2 9.2a6 6 0 01-8.5-8.5l9.2-9.2a4 4 0 015.7 5.7l-9.2 9.2a2 2 0 01-2.9-2.9l8.5-8.4"/></svg>
        <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $doc->original_filename }}</span>
    </a>
@endforeach
