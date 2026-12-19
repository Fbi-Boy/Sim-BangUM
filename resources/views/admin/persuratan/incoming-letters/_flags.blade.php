@if($letter->urgency !== 'normal' || $letter->confidentiality !== 'internal')
    <span style="display:flex; gap:5px; margin-top:4px;">
        @if($letter->confidentiality !== 'internal')<span class="badge badge-danger">{{ $letter::CONFIDENTIALITY_LABELS[$letter->confidentiality] ?? $letter->confidentiality }}</span>@endif
        @if($letter->urgency !== 'normal')<span class="badge badge-warning">{{ $letter::URGENCY_LABELS[$letter->urgency] ?? $letter->urgency }}</span>@endif
    </span>
@endif
