@if(in_array($item->status, ['rejected', 'cancelled']) && $item->rejection_reason)
    <div style="margin-top:4px; max-width:240px; font-size:11.5px; color:var(--text-muted); white-space:normal;">Alasan: {{ $item->rejection_reason }}</div>
@endif
