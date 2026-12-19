<?php

namespace App\Support;

use App\Models\ArchiveRecord;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\BmdAsset;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\OfficialTravelRequest;
use App\Models\OutgoingLetter;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\SupplyItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Pencarian di bar atas. Hanya mencari data yang halamannya memang boleh dibuka user. */
class GlobalSearch
{
    private const PER_GROUP = 4;

    /**
     * Kata kuncinya dibaca macro searchSimbu dari ?q=.
     *
     * @return list<array{group: string, title: string, detail: string, url: string}>
     */
    public static function results(User $user): array
    {
        $results = [];
        foreach (self::sources($user) as [$group, $query, $columns, $route]) {
            $rows = $query->with(RecordLabel::relations($query->getModel()))->searchSimbu($columns)->latest($query->getModel()->getQualifiedKeyName())->limit(self::PER_GROUP)->get();
            foreach ($rows as $row) {
                $results[] = ['group' => $group, 'title' => RecordLabel::title($row), 'detail' => self::detail($row), 'url' => str_ends_with($route, '.index') ? route($route, ['q' => $row->getAttribute($columns[0])]) : route($route, $row)];
            }
        }

        return $results;
    }

    private static function detail(Model $row): string
    {
        $number = $row->external_letter_number ?? $row->official_letter_number ?? $row->request_number ?? $row->booking_number ?? $row->loan_number ?? $row->event_number;

        return collect([$number, RecordLabel::detail($row)])->filter(fn (?string $text) => filled($text) && $text !== '-')->join(' · ');
    }

    /** @return list<array{string, Builder, list<string>, string}> kelompok, data, kolom yang dicari, halaman tujuan */
    private static function sources(User $user): array
    {
        $own = [['Disposisi Saya', LetterDisposition::forUser($user->id), ['instruction', 'incomingLetter.subject', 'incomingLetter.sender_name'], 'dispositions.show']];
        $mine = fn (string $model): Builder => $model::where('requester_user_id', $user->id);
        foreach (RequestMenus::for($user) as $menu) {
            $own[] = match ($menu) {
                'asset-loans' => ['Pinjaman Saya', $mine(AssetLoan::class), ['loan_number', 'asset.name'], 'pegawai.asset-loans.index'],
                'stock-requests' => ['Permintaan ATK Saya', $mine(StockRequest::class), ['request_number', 'purpose', 'items.supplyItem.name'], 'pegawai.stock-requests.index'],
                'room-bookings' => ['Booking Saya', $mine(RoomBooking::class), ['booking_number', 'purpose', 'room.name'], 'pegawai.room-bookings.index'],
                'vehicle-requests' => ['Permohonan Kendaraan Saya', $mine(VehicleRequest::class), ['request_number', 'purpose', 'destination'], 'pegawai.vehicle-requests.index'],
                'travel-requests' => ['Perjalanan Dinas Saya', $mine(OfficialTravelRequest::class), ['request_number', 'purpose', 'destination'], 'pegawai.travel-requests.show'],
                'cash-requests' => ['Pengajuan Uang Saya', $mine(CashRequest::class), ['request_number', 'purpose', 'basis'], 'pegawai.cash-requests.index'],
            };
        }

        $modules = [
            'admin_persuratan' => [
                ['Surat Masuk', IncomingLetter::query(), ['subject', 'sender_name', 'external_letter_number'], 'admin.persuratan.incoming-letters.show'],
                ['Surat Keluar', OutgoingLetter::query(), ['subject', 'recipient_name', 'official_letter_number'], 'admin.persuratan.outgoing-letters.show'],
            ],
            'petugas_arsip' => [['Arsip', ArchiveRecord::query(), ['archive_code', 'title'], 'admin.arsip.records.show']],
            'admin_inventaris' => [
                ['Aset', Asset::query(), ['asset_code', 'name', 'brand'], 'admin.inventaris.assets.show'],
                ['Peminjaman Aset', AssetLoan::query(), ['loan_number', 'asset.name', 'requester.name'], 'admin.inventaris.loans.show'],
                ['Item ATK', SupplyItem::query(), ['sku', 'name'], 'admin.inventaris.supply-items.show'],
            ],
            'pengurus_bmd' => [['Barang Milik Daerah', BmdAsset::query(), ['bmd_code', 'name', 'holder_name'], 'admin.barang-daerah.assets.show']],
            'admin_kendaraan' => [
                ['Kendaraan', Vehicle::query(), ['license_plate', 'make', 'model'], 'admin.kendaraan.vehicles.show'],
                ['Permohonan Kendaraan', VehicleRequest::query(), ['request_number', 'destination', 'requester.name'], 'admin.kendaraan.requests.show'],
            ],
            'admin_fasilitas' => [['Booking Ruangan', RoomBooking::query(), ['booking_number', 'purpose', 'room.name', 'requester.name'], 'admin.fasilitas.bookings.show']],
            'admin_protokol' => [['Kegiatan', Event::query(), ['event_number', 'title', 'location'], 'admin.protokol.events.show']],
            'admin_perjalanan_dinas' => [['Perjalanan Dinas', OfficialTravelRequest::query(), ['request_number', 'destination', 'requester.name'], 'admin.perjalanan-dinas.requests.show']],
            'super_admin' => [['Pengguna', User::query(), ['name', 'email', 'employee_number'], 'super-admin.users.edit']],
        ];
        $sources = [];
        foreach ($modules as $role => $list) {
            if ($user->hasAnyRole(['super_admin', $role])) {
                array_push($sources, ...$list);
            }
        }

        return [...$sources, ...$own];
    }
}
