@extends('layouts.app')
@section('title', 'Permintaan ATK')

@section('content')
<style>
    .st-table .form-control { min-width:100px; } .st-table td { vertical-align:top; } .st-stock { padding-top:12px; font-size:12.5px; color:var(--text-muted); }
    .st-summary { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-top:16px; font-size:13px; color:var(--text-muted); } .st-summary strong { color:var(--text-main); }
</style>
    <x-page-head title="Permintaan Alat Tulis Kantor" desc="Pilih barang yang dibutuhkan dan tentukan jumlah permintaan." :back="route('pegawai.stock-requests.index')" back-label="Kembali ke Permintaan ATK" />

    @include('partials.flash')

    <form method="POST" action="{{ route('pegawai.stock-requests.store') }}" enctype="multipart/form-data" id="stockForm">
        @csrf

        <div class="table-card iv-card">
            <h3>Informasi Permintaan</h3>
            <div class="iv-form">
            <div>
                <label class="form-label" for="purpose">Keperluan permintaan *</label>
                <textarea class="form-control" id="purpose" name="purpose" rows="3" required placeholder="Contoh: Kebutuhan administrasi kegiatan kantor...">{{ old('purpose') }}</textarea>
            </div>

            <div>
                <label class="form-label" for="needed_at">Tanggal dibutuhkan *</label>
                <input class="form-control" type="date" id="needed_at" name="needed_at" value="{{ old('needed_at') }}" required style="max-width:300px;">
            </div>
            </div>
        </div>

        <div class="table-card iv-card">
            <h3>Daftar Barang yang Diminta</h3>
            <p class="iv-text">Setiap barang cukup dipilih sekali.</p>
            <div class="table-wrap">
                <table class="data-table st-table" style="min-width:570px;">
                    <thead>
                        <tr>
                            <th style="width:48%;">Nama barang</th>
                            <th style="width:22%;">Jumlah</th>
                            <th style="width:22%;">Stok saat ini</th>
                            <th style="width:8%;text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="stockRows">
                        @php
                            $oldItems = old('items', [['id' => '', 'qty' => 1]]);
                        @endphp

                        @foreach($oldItems as $index => $oldItem)
                            <tr class="stock-row">
                                <td>
                                    <select class="form-control item-select" name="items[{{ $index }}][id]" required>
                                        <option value="">Pilih barang</option>
                                        @foreach($items as $item)
                                            <option value="{{ $item->id }}" data-stock="{{ $item->current_stock }}" data-unit="{{ $item->unit }}" @selected(($oldItem['id'] ?? '') == $item->id)>
                                                {{ $item->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-error">@error("items.$index.id"){{ $message }}@enderror</div>
                                </td>
                                <td>
                                    <input class="form-control qty-input" type="number" name="items[{{ $index }}][qty]" min="1" value="{{ $oldItem['qty'] ?? 1 }}" required>
                                    <div class="form-error">@error("items.$index.qty"){{ $message }}@enderror</div>
                                </td>
                                <td><div class="st-stock">Pilih barang dahulu</div></td>
                                <td style="text-align:center;"><x-button class="st-remove" variant="danger-soft" size="sm">Hapus</x-button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="st-summary">
                <x-button id="addStockRow" variant="soft" size="sm">Tambah Barang</x-button>
                <span><strong id="totalKinds">0</strong> jenis barang, jumlah <strong id="totalQty">0</strong></span>
            </div>
        </div>

        <div class="table-card iv-card form-grid">
            <h3>Lampiran</h3>
            @include('partials.document-input')
            <div class="form-foot"><x-button type="submit" submit-loading>Kirim Permintaan</x-button><x-button :href="route('pegawai.stock-requests.index')" variant="secondary">Batal</x-button></div>
        </div>
    </form>

<template id="stockOptionTemplate">
    <option value="">Pilih barang</option>
    @foreach($items as $item)
        <option value="{{ $item->id }}" data-stock="{{ $item->current_stock }}" data-unit="{{ $item->unit }}">{{ $item->name }}</option>
    @endforeach
</template>

<script>
(function () {
    const rows = document.getElementById('stockRows');
    const addButton = document.getElementById('addStockRow');
    const optionTemplate = document.getElementById('stockOptionTemplate');
    const form = document.getElementById('stockForm');
    if (!rows || !addButton || !optionTemplate) return;

    let nextIndex = Math.max(0, ...Array.from(rows.querySelectorAll('[name^="items["]')).map(el => {
        const match = el.name.match(/^items\[(\d+)\]/);
        return match ? Number(match[1]) + 1 : 0;
    }));

    function updateSummary() {
        const allRows = Array.from(rows.querySelectorAll('.stock-row'));
        let total = 0;
        let kinds = 0;

        allRows.forEach(row => {
            const select = row.querySelector('.item-select');
            const qty = row.querySelector('.qty-input');
            if (! select.value) { return; }
            kinds++;
            total += Math.max(0, Number(qty.value) || 0);
        });

        document.getElementById('totalKinds').textContent = kinds;
        document.getElementById('totalQty').textContent = total;
        updateDuplicateOptions();
    }

    function updateDuplicateOptions() {
        const selects = Array.from(rows.querySelectorAll('.item-select'));
        const selected = selects.map(s => s.value).filter(Boolean);

        selects.forEach(select => {
            Array.from(select.options).forEach(option => {
                if (!option.value) return;
                option.disabled = selected.includes(option.value) && select.value !== option.value;
            });
        });
    }

    function updateStock(row) {
        const select = row.querySelector('.item-select');
        const display = row.querySelector('.st-stock');
        const option = select.options[select.selectedIndex];

        if (!select.value) {
            display.textContent = 'Pilih barang dahulu';
        } else {
            const stock = option.dataset.stock ?? '-';
            const unit = option.dataset.unit ?? '';
            display.textContent = 'Tersedia: ' + stock + ' ' + unit;
        }
    }

    function addRow() {
        const index = nextIndex++;
        const tr = document.createElement('tr');
        tr.className = 'stock-row';

        const select = document.createElement('select');
        select.className = 'form-control item-select';
        select.name = `items[${index}][id]`;
        select.required = true;
        select.innerHTML = optionTemplate.innerHTML;

        const qty = document.createElement('input');
        qty.className = 'form-control qty-input';
        qty.type = 'number';
        qty.name = `items[${index}][qty]`;
        qty.min = '1';
        qty.value = '1';
        qty.required = true;

        const tdItem = document.createElement('td');
        tdItem.appendChild(select);

        const tdQty = document.createElement('td');
        tdQty.appendChild(qty);

        const tdStock = document.createElement('td');
        const stock = document.createElement('div');
        stock.className = 'st-stock';
        stock.textContent = 'Pilih barang dahulu';
        tdStock.appendChild(stock);

        const tdAction = document.createElement('td');
        tdAction.style.textAlign = 'center';
        tdAction.appendChild(rows.querySelector('.st-remove').cloneNode(true));

        tr.append(tdItem, tdQty, tdStock, tdAction);
        rows.appendChild(tr);
        updateSummary();
        select.focus();
    }

    rows.addEventListener('change', function (e) {
        if (e.target.classList.contains('item-select')) {
            updateStock(e.target.closest('.stock-row'));
            updateSummary();
        }
        if (e.target.classList.contains('qty-input')) updateSummary();
    });

    rows.addEventListener('input', function (e) {
        if (e.target.classList.contains('qty-input')) updateSummary();
    });

    rows.addEventListener('click', function (e) {
        const button = e.target.closest('.st-remove');
        if (!button) return;

        const allRows = rows.querySelectorAll('.stock-row');
        if (allRows.length <= 1) {
            alert('Minimal harus ada satu baris barang.');
            return;
        }

        button.closest('.stock-row').remove();
        updateSummary();
    });

    addButton.addEventListener('click', addRow);

    form.addEventListener('submit', function (e) {
        const selects = Array.from(rows.querySelectorAll('.item-select'));
        const values = selects.map(s => s.value).filter(Boolean);
        const hasDuplicate = values.length !== new Set(values).size;

        if (hasDuplicate) {
            e.preventDefault();
            alert('Ada barang yang dipilih lebih dari satu kali. Periksa kembali daftar barang.');
            return;
        }

        if (selects.some(s => !s.value)) {
            e.preventDefault();
            alert('Pilih barang untuk setiap baris atau hapus baris yang tidak digunakan.');
        }
    });

    rows.querySelectorAll('.stock-row').forEach(row => updateStock(row));
    updateSummary();
})();
</script>
@endsection
