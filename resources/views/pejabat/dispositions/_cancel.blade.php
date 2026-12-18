@if($disposition->canBeCancelledBy(auth()->user()))
    <form method="POST" action="{{ route('pejabat.dispositions.cancel', $disposition) }}" onsubmit="var r = prompt('Alasan membatalkan disposisi ini? Disposisi lanjutannya ikut dibatalkan.'); if (!r || !r.trim()) return false; this.reason.value = r;">
        @csrf
        <input type="hidden" name="reason">
        <x-button type="submit" variant="danger-soft" size="xs">Batalkan</x-button>
    </form>
@endif
