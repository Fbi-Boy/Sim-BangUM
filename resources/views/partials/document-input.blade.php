<div class="{{ $class ?? '' }}">
    <label class="form-label" for="documents">Lampiran pendukung (opsional)</label>
    <input type="file" name="documents[]" id="documents" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
    <small style="display:block; margin-top:6px; font-size:11.5px; color:var(--text-muted);">Dilihat pejabat saat meninjau. Maksimal 5 file, 10 MB per file: PDF, gambar, Word, Excel, atau PowerPoint.</small>
    @foreach($errors->get('documents*') as $messages)
        @foreach((array) $messages as $message)<div style="margin-top:5px; font-size:11.5px; color:#dc2626;">{{ $message }}</div>@endforeach
    @endforeach
</div>
