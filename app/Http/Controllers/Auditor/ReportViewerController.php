<?php

namespace App\Http\Controllers\Auditor;

use App\Http\Controllers\Controller;
use App\Models\AssetLoan;
use App\Models\IncomingLetter;
use App\Models\OfficialTravelRequest;
use App\Models\OutgoingLetter;
use App\Models\RoomBooking;
use App\Models\StockRequest;
use App\Models\VehicleRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportViewerController extends Controller
{
    public function index()
    {
        return view('auditor.reports.index');
    }

    public function correspondence(): View
    {
        $tab = request()->query('tab') === 'outgoing' ? 'outgoing' : 'incoming';

        return view('auditor.reports.correspondence', [
            'tab' => $tab,
            'letters' => $tab === 'incoming'
                ? $this->rows(IncomingLetter::latest('received_at'), ['subject', 'sender_name', 'external_letter_number'], IncomingLetter::STATUS_LABELS)
                : $this->rows(OutgoingLetter::latest(), ['subject', 'recipient_name', 'official_letter_number'], OutgoingLetter::STATUS_LABELS),
            'counts' => $this->counts($tab === 'incoming' ? IncomingLetter::query() : OutgoingLetter::query()),
            'incomingCount' => IncomingLetter::count(),
            'outgoingCount' => OutgoingLetter::count(),
        ]);
    }

    public function loans(): View
    {
        return view('auditor.reports.loans', [
            'loans' => $this->rows(AssetLoan::with(['asset', 'requester'])->latest(), ['loan_number', 'asset.name', 'requester.name'], AssetLoan::STATUS_LABELS),
            'counts' => $this->counts(AssetLoan::query()),
        ]);
    }

    public function stock(): View
    {
        return view('auditor.reports.stock', [
            'requests' => $this->rows(StockRequest::with(['requester', 'items.supplyItem'])->latest(), ['request_number', 'requester.name', 'items.supplyItem.name'], StockRequest::STATUS_LABELS),
            'counts' => $this->counts(StockRequest::query()),
        ]);
    }

    public function vehicles(): View
    {
        return view('auditor.reports.vehicles', [
            'requests' => $this->rows(VehicleRequest::with(['vehicle', 'requester'])->latest(), ['request_number', 'destination', 'requester.name', 'vehicle.license_plate'], VehicleRequest::STATUS_LABELS),
            'counts' => $this->counts(VehicleRequest::query()),
        ]);
    }

    public function bookings(): View
    {
        return view('auditor.reports.bookings', [
            'bookings' => $this->rows(RoomBooking::with(['room', 'requester'])->latest(), ['booking_number', 'purpose', 'room.name', 'requester.name'], RoomBooking::STATUS_LABELS),
            'counts' => $this->counts(RoomBooking::query()),
        ]);
    }

    public function travel(): View
    {
        return view('auditor.reports.travel', [
            'requests' => $this->rows(OfficialTravelRequest::with(['requester', 'participants'])->latest(), ['request_number', 'destination', 'requester.name'], OfficialTravelRequest::STATUS_LABELS),
            'counts' => $this->counts(OfficialTravelRequest::query()),
        ]);
    }

    /**
     * @param  list<string>  $columns
     * @param  array<string, string>  $labels
     */
    private function rows(Builder $query, array $columns, array $labels): LengthAwarePaginator
    {
        $status = request()->query('status');

        return $query->when(is_string($status) && isset($labels[$status]), fn ($q) => $q->where('status', $status))
            ->searchSimbu($columns)->latest('id')->paginateSimbu();
    }

    private function counts(Builder $query): Collection
    {
        return $query->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
    }

    public function exportCsv(string $type): StreamedResponse
    {
        $filename = "laporan-{$type}-".now()->format('Ymd-His').'.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($type === 'asset-loans') {
                fputcsv($out, ['No Pinjaman', 'Aset', 'Pemohon', 'Mulai', 'Kembali', 'Status']);
                AssetLoan::with(['asset', 'requester'])->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [$r->loan_number, $r->asset->name ?? '-', $r->requester->name ?? '-', $r->starts_at?->format('Y-m-d'), $r->expected_return_at?->format('Y-m-d'), $r->status]);
                    }
                });
            } elseif ($type === 'incoming-letters') {
                fputcsv($out, ['Agenda', 'Nomor', 'Pengirim', 'Perihal', 'Tanggal', 'Status']);
                IncomingLetter::chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [$r->register_year.'/'.str_pad($r->agenda_sequence, 4, '0', STR_PAD_LEFT), $r->external_letter_number, $r->sender_name, $r->subject, $r->letter_date?->format('Y-m-d'), $r->status]);
                    }
                });
            } elseif ($type === 'vehicle-requests') {
                fputcsv($out, ['No', 'Pemohon', 'Tujuan', 'Berangkat', 'Status']);
                VehicleRequest::with(['requester', 'vehicle'])->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [$r->request_number, $r->requester->name, $r->destination, $r->starts_at?->format('Y-m-d H:i'), $r->status]);
                    }
                });
            } elseif ($type === 'stock-requests') {
                fputcsv($out, ['No', 'Pemohon', 'Item', 'Qty', 'Status']);
                StockRequest::with(['requester', 'items.supplyItem'])->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        foreach ($r->items as $it) {
                            fputcsv($out, [$r->request_number, $r->requester->name, $it->supplyItem->name ?? '-', $it->requested_quantity, $r->status]);
                        }
                    }
                });
            } elseif ($type === 'travel-requests') {
                fputcsv($out, ['No', 'Surat Tugas', 'Pemohon', 'Tujuan', 'Berangkat', 'Kembali', 'Rencana Biaya', 'Biaya Terpakai', 'Status']);
                OfficialTravelRequest::with(['requester', 'participants'])->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [$r->request_number, $r->assignment_number, $r->requester->name, $r->place(), $r->departure_at->format('Y-m-d H:i'), $r->return_at->format('Y-m-d H:i'), $r->total(), $r->total('used'), $r->statusLabel()]);
                    }
                });
            }
            fclose($out);
        }, $filename, $headers);
    }
}
