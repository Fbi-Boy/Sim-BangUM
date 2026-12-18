<form method="POST" action="{{ $url }}" style="display:inline-block; margin:0;" onsubmit="var r = prompt('Alasan pengajuan ini tidak bisa dilaksanakan?'); if (!r || !r.trim()) return false; this.rejection_reason.value = r;">
    @csrf
    <input type="hidden" name="rejection_reason">
    <x-button type="submit" variant="danger-soft" size="sm">Batalkan</x-button>
</form>
