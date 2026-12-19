@extends('layouts.app')
@section('title', 'Peminjaman Aset')

@section('content')
    <x-page-head title="Pengajuan Peminjaman Aset" desc="Pilih aset yang diperlukan dan tentukan periode peminjaman." :back="route('pegawai.asset-loans.index')" back-label="Kembali ke Peminjaman Aset" />

    @include('partials.flash')

    <form method="POST" action="{{ route('pegawai.asset-loans.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="iv-grid">
            <div>
                <div class="table-card iv-card">
                    <h3>Aset</h3>
                    <div class="iv-form">
                    <div>
                        <label class="form-label" for="asset_id">Aset yang dipinjam *</label>
                        <select class="form-control" id="asset_id" name="asset_id" required>
                            <option value="">Pilih aset</option>
                            @foreach($assets as $asset)
                                <option value="{{ $asset->id }}"
                                    data-name="{{ $asset->name }}"
                                    data-code="{{ $asset->asset_code }}"
                                    @selected(old('asset_id') == $asset->id)>
                                    {{ $asset->name }} — {{ $asset->asset_code }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <dl class="iv-rows" id="assetPreview">
                        <div class="iv-row"><dt>Aset yang dipilih</dt><dd id="assetPreviewName">Belum ada aset dipilih</dd></div>
                        <div class="iv-row"><dt>Kode aset</dt><dd id="assetPreviewCode">-</dd></div>
                    </dl>

                    <div>
                        <label class="form-label" for="purpose">Keperluan peminjaman *</label>
                        <textarea class="form-control" id="purpose" name="purpose" required placeholder="Jelaskan tujuan penggunaan aset...">{{ old('purpose') }}</textarea>
                    </div>
                    </div>
                </div>

                <div class="table-card iv-card">
                    <h3>Periode Peminjaman</h3>
                    <div class="form-grid">
                        <div>
                            <label class="form-label" for="starts_at">Mulai peminjaman *</label>
                            <input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at') }}" required>
                        </div>
                        <div>
                            <label class="form-label" for="expected_return_at">Rencana pengembalian *</label>
                            <input class="form-control" type="datetime-local" id="expected_return_at" name="expected_return_at" value="{{ old('expected_return_at') }}" required>
                        </div>
                    </div>
                </div>

                <div class="table-card iv-card form-grid">
                    <h3>Lampiran</h3>
                    @include('partials.document-input')
                    <div class="form-foot"><x-button type="submit" submit-loading>Ajukan Peminjaman</x-button><x-button :href="route('pegawai.asset-loans.index')" variant="secondary">Batal</x-button></div>
                </div>
            </div>

            <div class="table-card iv-card">
                <h3>Ketentuan Peminjaman</h3>
                <p class="iv-text">Pastikan aset yang dipilih sesuai kebutuhan pekerjaan. Gunakan aset dengan bertanggung jawab dan kembalikan sesuai jadwal.</p>
                <p class="iv-text">Pengajuan akan diproses sesuai prosedur peminjaman aset kantor.</p>
            </div>
        </div>
    </form>

<script>
(function () {
    const select = document.getElementById('asset_id');
    const previewName = document.getElementById('assetPreviewName');
    const previewCode = document.getElementById('assetPreviewCode');
    const start = document.getElementById('starts_at');
    const end = document.getElementById('expected_return_at');

    function updateAssetPreview() {
        const option = select.options[select.selectedIndex];

        if (!select.value) {
            previewName.textContent = 'Belum ada aset dipilih';
            previewCode.textContent = '-';
            return;
        }

        previewName.textContent = option.dataset.name || option.textContent.trim();
        previewCode.textContent = option.dataset.code || '-';
    }

    select.addEventListener('change', updateAssetPreview);
    updateAssetPreview();

    start.addEventListener('change', function () {
        end.min = start.value || '';
        if (start.value && end.value && end.value < start.value) end.value = '';
    });

    end.addEventListener('change', function () {
        if (start.value && end.value && end.value < start.value) {
            alert('Tanggal pengembalian harus setelah tanggal mulai peminjaman.');
            end.value = '';
        }
    });
})();
</script>
@endsection
