@extends('layouts.app')
@section('title', 'Pengajuan Kendaraan')

@section('content')
    <x-page-head title="Pengajuan Kendaraan" desc="Ajukan penggunaan kendaraan dinas untuk mendukung kegiatan pekerjaan." :back="route('pegawai.vehicle-requests.index')" back-label="Kembali ke Pengajuan Kendaraan" />

    @include('partials.flash')

    <form method="POST" action="{{ route('pegawai.vehicle-requests.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="iv-grid">
            <div>
                <div class="table-card iv-card">
                    <h3>Tujuan Penggunaan</h3>
                    <div class="iv-form">
                    <div>
                        <label class="form-label" for="destination">Tujuan perjalanan *</label>
                        <input class="form-control" id="destination" name="destination" value="{{ old('destination') }}" required placeholder="Contoh: Kantor Kecamatan">
                    </div>

                    <div>
                        <label class="form-label" for="purpose">Keperluan *</label>
                        <textarea class="form-control" id="purpose" name="purpose" required placeholder="Jelaskan keperluan penggunaan kendaraan...">{{ old('purpose') }}</textarea>
                    </div>
                    </div>
                </div>

                <div class="table-card iv-card">
                    <h3>Jadwal dan Penumpang</h3>
                    <div class="form-grid">
                        <div>
                            <label class="form-label" for="starts_at">Waktu berangkat *</label>
                            <input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at') }}" required>
                        </div>
                        <div>
                            <label class="form-label" for="ends_at">Waktu selesai *</label>
                            <input class="form-control" type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at') }}" required>
                        </div>
                        <div>
                            <label class="form-label" for="passenger_count">Jumlah penumpang *</label>
                            <input class="form-control" type="number" id="passenger_count" name="passenger_count" min="1" value="{{ old('passenger_count', 1) }}" required>
                            <small class="form-hint">Masukkan jumlah seluruh penumpang, termasuk pemohon jika ikut.</small>
                        </div>
                    </div>
                </div>

                <div class="table-card iv-card form-grid">
                    <h3>Lampiran</h3>
                    @include('partials.document-input')
                    <div class="form-foot"><x-button type="submit" submit-loading>Kirim Pengajuan</x-button><x-button :href="route('pegawai.vehicle-requests.index')" variant="secondary">Batal</x-button></div>
                </div>
            </div>

            <div class="table-card iv-card">
                    <h3>Informasi Pengajuan</h3>
                    <p class="iv-text">Pengajuan akan diteruskan untuk diperiksa oleh petugas yang berwenang. Pastikan jadwal dan jumlah penumpang sudah sesuai.</p>
                    <ul class="iv-text" style="padding-left:18px;">
                        <li>Isi tujuan secara spesifik.</li>
                        <li>Jelaskan keperluan dengan singkat.</li>
                        <li>Pastikan waktu selesai setelah keberangkatan.</li>
                        <li>Sesuaikan jumlah penumpang dengan kebutuhan.</li>
                    </ul>
            </div>
        </div>
    </form>

<script>
(function () {
    const start = document.getElementById('starts_at');
    const end = document.getElementById('ends_at');
    if (!start || !end) return;

    start.addEventListener('change', function () {
        end.min = start.value || '';
        if (start.value && end.value && end.value < start.value) end.value = '';
    });

    end.addEventListener('change', function () {
        if (start.value && end.value && end.value < start.value) {
            alert('Waktu selesai harus setelah waktu keberangkatan.');
            end.value = '';
        }
    });
})();
</script>
@endsection
