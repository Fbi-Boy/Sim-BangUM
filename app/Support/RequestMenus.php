<?php

namespace App\Support;

use App\Models\User;

/** Menu "Pengajuan Saya" yang sesuai untuk tiap role. Dipakai sidebar dan pembatas akses halaman. */
class RequestMenus
{
    public const MENUS = [
        'asset-loans' => 'Pinjam Aset',
        'stock-requests' => 'Minta ATK',
        'room-bookings' => 'Booking Ruangan',
        'vehicle-requests' => 'Kendaraan',
        'travel-requests' => 'Perjalanan Dinas',
        'cash-requests' => 'Pengajuan Uang',
    ];

    /** Role yang tidak mendapat semua menu. Admin modul tidak mengajukan ke modul yang ia layani sendiri. */
    private const LIMITED = [
        'super_admin' => [],
        'auditor' => [],
        'kepala_bagian' => ['room-bookings', 'vehicle-requests', 'travel-requests'],
        'kasubbag' => ['room-bookings', 'vehicle-requests', 'travel-requests', 'cash-requests'],
        'pengemudi' => ['travel-requests', 'cash-requests'],
        'admin_inventaris' => ['room-bookings', 'vehicle-requests', 'travel-requests', 'cash-requests'],
        'admin_kendaraan' => ['asset-loans', 'stock-requests', 'room-bookings', 'travel-requests', 'cash-requests'],
        'admin_fasilitas' => ['asset-loans', 'stock-requests', 'vehicle-requests', 'travel-requests', 'cash-requests'],
        'admin_perjalanan_dinas' => ['asset-loans', 'stock-requests', 'room-bookings', 'vehicle-requests', 'cash-requests'],
        'bendahara' => ['asset-loans', 'stock-requests', 'room-bookings', 'vehicle-requests', 'travel-requests'],
    ];

    /** @return list<string> nama menu pengajuan untuk satu role */
    public static function labelsFor(string $code): array
    {
        return array_values(array_intersect_key(self::MENUS, array_flip(self::LIMITED[$code] ?? array_keys(self::MENUS))));
    }

    /** @return list<string> */
    public static function for(User $user): array
    {
        return $user->activeRoleCodes()->flatMap(fn (string $code) => self::LIMITED[$code] ?? array_keys(self::MENUS))->unique()->values()->all();
    }
}
