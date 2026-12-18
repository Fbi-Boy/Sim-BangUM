<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Lampiran pendukung pada pengajuan pegawai. */
class RequestDocuments
{
    /** Admin modul yang melaksanakan tiap jenis pengajuan. */
    private const MODULE_ADMINS = [
        'asset-loan' => 'admin_inventaris',
        'vehicle-request' => 'admin_kendaraan',
        'room-booking' => 'admin_fasilitas',
        'stock-request' => 'admin_inventaris',
        'travel-request' => 'admin_perjalanan_dinas',
    ];

    public static function validate(Request $request): void
    {
        $request->validate([
            'documents' => 'nullable|array|max:5',
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,ppt,pptx|max:10240',
        ], [
            'documents.max' => 'Maksimal 5 lampiran.',
            'documents.*.mimes' => 'Lampiran harus PDF, gambar, Word, Excel, atau PowerPoint.',
            'documents.*.max' => 'Ukuran tiap lampiran maksimal 10 MB.',
        ]);
    }

    public static function store(Model $model, Request $request): void
    {
        foreach ($request->file('documents', []) as $file) {
            $model->documents()->create([
                'title' => $file->getClientOriginalName(),
                'disk' => 'local',
                'path' => $file->store('requests/'.self::type($model).'/'.$model->id, 'local'),
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size_bytes' => $file->getSize(),
                'uploaded_by_user_id' => $request->user()->id,
            ]);
        }
    }

    public static function type(Model $model): string
    {
        return (string) array_search($model::class, RequestApproval::TYPES, true);
    }

    /** Pemohon, pejabat pemutus, auditor, dan admin modul terkait. */
    public static function isVisibleTo(Model $model, User $user): bool
    {
        return (int) $model->requester_user_id === (int) $user->id
            || $user->hasAnyRole([...DispositionHierarchy::DISPOSER_ROLES, 'auditor', self::MODULE_ADMINS[self::type($model)]]);
    }
}
