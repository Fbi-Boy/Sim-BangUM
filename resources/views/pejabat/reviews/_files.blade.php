@foreach($update->documents as $doc)
    <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; margin-top:6px; padding:8px 10px; border:1px solid var(--border-color); border-radius:8px; font-size:12.5px;">
        <span style="min-width:0; overflow-wrap:anywhere;">{{ $doc->original_filename }} <small style="color:var(--text-muted);">({{ $doc->humanSize() }})</small></span>
        <a href="{{ route('dispositions.documents.download', [$update->letter_disposition_id, $doc]) }}" class="btn-open" style="padding:4px 10px;">Unduh</a>
    </div>
@endforeach
