<?php

namespace App\Support;

use App\Models\AssetLoan;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\EventTask;
use App\Models\LetterDisposition;
use App\Models\OfficialTravelRequest;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use Illuminate\Database\Eloquent\Model;

/** Nama singkat satu data, dipakai notifikasi dan pencarian di bar atas. */
class RecordLabel
{
    /** Relasi yang dibaca title() dan detail(), supaya bisa dimuat sekaligus. */
    private const RELATIONS = [
        AssetLoan::class => ['asset', 'requester'],
        StockRequest::class => ['requester'],
        RoomBooking::class => ['room', 'requester'],
        VehicleRequest::class => ['requester'],
        OfficialTravelRequest::class => ['requester'],
        VehicleExpense::class => ['vehicle', 'requester'],
        CashRequest::class => ['requester'],
        Event::class => ['requester'],
        EventTask::class => ['event'],
        VehicleAssignment::class => ['request', 'vehicle'],
        LetterDisposition::class => ['incomingLetter', 'fromUser'],
    ];

    /** @return list<string> */
    public static function relations(Model $model): array
    {
        return self::RELATIONS[$model::class] ?? [];
    }

    public static function title(Model $model): string
    {
        return match ($model::class) {
            AssetLoan::class => $model->asset?->name,
            RoomBooking::class => $model->room?->name,
            VehicleRequest::class, OfficialTravelRequest::class => $model->destination,
            VehicleExpense::class => (VehicleExpense::TYPE_LABELS[$model->type] ?? $model->type).' '.VehicleExpense::rupiah($model->cost),
            CashRequest::class => (CashRequest::KIND_LABELS[$model->kind] ?? $model->kind).' '.VehicleExpense::rupiah($model->amount),
            StockRequest::class => $model->purpose,
            EventTask::class => $model->task_title,
            VehicleAssignment::class => $model->request?->destination,
            LetterDisposition::class => $model->incomingLetter?->subject,
            Vehicle::class => $model->license_plate,
            default => $model->title ?? $model->subject ?? $model->name,
        } ?? '-';
    }

    /** Keterangan kedua: pemohon, pengirim, atau nomor datanya. */
    public static function detail(Model $model): string
    {
        return match ($model::class) {
            EventTask::class => $model->event?->title,
            VehicleAssignment::class => $model->vehicle?->license_plate,
            LetterDisposition::class => $model->fromUser?->name,
            Vehicle::class => implode(', ', $model->reminders()) ?: trim($model->make.' '.$model->model),
            User::class => $model->email,
            default => array_key_exists('requester_user_id', $model->getAttributes()) || $model instanceof VehicleExpense || $model instanceof Event
                ? $model->requester?->name
                : $model->sender_name ?? $model->recipient_name ?? $model->archive_code ?? $model->asset_code ?? $model->bmd_code ?? $model->sku,
        } ?? '-';
    }
}
