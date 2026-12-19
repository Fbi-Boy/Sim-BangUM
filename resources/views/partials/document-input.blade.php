<div class="{{ $class ?? '' }}">
    <label class="form-label" for="documents">{{ $label ?? 'Lampiran pendukung' }}{{ ($optional ?? true) ? ' (opsional)' : '' }}</label>
    <input type="file" name="documents[]" id="documents" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
    <small class="form-hint">{{ $hint ?? 'Dilihat pejabat saat meninjau.' }} Maksimal 5 file, 10 MB per file: PDF, gambar, Word, Excel, atau PowerPoint.</small>
    @foreach($errors->get('documents*') as $messages)
        @foreach((array) $messages as $message)<div class="form-error">{{ $message }}</div>@endforeach
    @endforeach
</div>
