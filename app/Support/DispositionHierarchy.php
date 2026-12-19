<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Aturan hierarki disposisi berbasis role.
 *
 * Kepala Bagian  -> Kasubbag, pegawai, operator modul
 * Kasubbag       -> pegawai, operator modul
 * Super Admin    -> semua penerima
 */
class DispositionHierarchy
{
    /** Role operator modul yang bisa menerima disposisi. */
    public const OPERATOR_ROLES = [
        'admin_inventaris', 'petugas_arsip', 'admin_kendaraan', 'admin_fasilitas',
        'admin_protokol', 'admin_perjalanan_dinas', 'pengurus_bmd', 'pengemudi', 'bendahara',
    ];

    /** Role yang boleh membuat disposisi. */
    public const DISPOSER_ROLES = ['super_admin', 'kepala_bagian', 'kasubbag'];

    /** Role yang bisa menerima disposisi (menu "Disposisi Saya"). */
    public const RECEIVER_ROLES = [
        'super_admin', 'kepala_bagian', 'kasubbag', 'pegawai',
        'admin_inventaris', 'petugas_arsip', 'admin_kendaraan', 'admin_fasilitas',
        'admin_protokol', 'admin_perjalanan_dinas', 'pengurus_bmd', 'pengemudi', 'bendahara',
    ];

    /** Role yang boleh menerima surat dari admin persuratan (disposisi pertama). */
    public const HEAD_ROLES = ['kepala_bagian'];

    public static function canDispose(User $user): bool
    {
        return $user->hasAnyRole(self::DISPOSER_ROLES);
    }

    /** Role yang boleh dituju oleh $user. */
    public static function subordinateRolesOf(User $user): array
    {
        if ($user->hasRole('super_admin')) {
            return array_merge(['kepala_bagian', 'kasubbag', 'pegawai'], self::OPERATOR_ROLES);
        }
        if ($user->hasRole('kepala_bagian')) {
            return array_merge(['kasubbag', 'pegawai'], self::OPERATOR_ROLES);
        }
        if ($user->hasRole('kasubbag')) {
            return array_merge(['pegawai'], self::OPERATOR_ROLES);
        }

        return [];
    }

    /** Daftar user yang boleh menerima disposisi dari $user. */
    public static function recipientsFor(User $user): Collection
    {
        $roles = self::subordinateRolesOf($user);
        if ($roles === []) {
            return collect();
        }

        return User::query()
            ->with('roles')
            ->whereKeyNot($user->id)
            ->whereHas('roles', fn ($q) => $q->whereIn('code', $roles)
                ->where('valid_from', '<=', now())
                ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now())))
            ->orderBy('name')
            ->get();
    }

    public static function canDisposeTo(User $from, int $toUserId): bool
    {
        return self::recipientsFor($from)->contains('id', $toUserId);
    }

    /** Daftar Kepala Bagian (tujuan penerusan surat oleh admin persuratan). */
    public static function heads(): Collection
    {
        return User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('code', self::HEAD_ROLES)
                ->where('valid_from', '<=', now())
                ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now())))
            ->orderBy('name')
            ->get();
    }
}
