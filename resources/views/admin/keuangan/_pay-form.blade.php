{{-- Form pembayaran bendahara: $action, $min --}}
<details style="margin-top:8px;"><summary style="cursor:pointer; font-size:12.5px; font-weight:600; color:var(--accent);">Catat pembayaran</summary>
    <form method="POST" action="{{ $action }}" style="display:grid; gap:6px; margin-top:8px;">@csrf
        <input type="date" name="paid_on" class="form-control" aria-label="Tanggal bayar" min="{{ $min->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required>
        <input name="payment_reference" class="form-control" aria-label="Nomor bukti transfer" placeholder="Nomor bukti transfer" maxlength="100" required>
        <x-button type="submit" size="sm">Sudah Dibayar</x-button>
    </form>
</details>
