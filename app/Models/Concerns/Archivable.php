<?php

namespace App\Models\Concerns;

use App\Models\ArchiveRecord;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Surat yang bisa didaftarkan sebagai arsip. Model wajib punya konstanta ARCHIVE_READY_STATUS. */
trait Archivable
{
    public function archiveRecord(): MorphOne
    {
        return $this->morphOne(ArchiveRecord::class, 'source');
    }

    /** Surat yang sudah tuntas tetapi belum didaftarkan petugas arsip. */
    public function scopeReadyForArchive($query)
    {
        return $query->where('status', self::ARCHIVE_READY_STATUS)->whereDoesntHave('archiveRecord');
    }
}
