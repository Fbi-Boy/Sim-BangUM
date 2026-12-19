<?php

namespace App\Http\Controllers\Admin\BarangDaerah;

use App\Http\Controllers\Controller;
use App\Models\BmdAsset;
use App\Models\BmdTransaction;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BmdReportController extends Controller
{
    /** Rekap mutasi tambah dan kurang per golongan untuk satu semester. */
    public function index(Request $request): View
    {
        $year = min(max($request->integer('year', now()->year), 1901), now()->year);
        $semester = $request->integer('semester', now()->month <= 6 ? 1 : 2) === 1 ? 1 : 2;
        $start = Carbon::create($year, $semester === 1 ? 1 : 7, 1)->toDateString();
        $end = Carbon::create($year, $semester === 1 ? 6 : 12, 1)->endOfMonth()->toDateString();

        $totals = BmdTransaction::whereDate('transaction_date', '<=', $end)->selectRaw(
            'group_code,
            sum(case when transaction_date < ? then quantity_change else 0 end) as opening_count,
            sum(case when transaction_date < ? then value_change else 0 end) as opening_value,
            sum(case when transaction_date >= ? and quantity_change > 0 then quantity_change else 0 end) as added_count,
            sum(case when transaction_date >= ? and value_change > 0 then value_change else 0 end) as added_value,
            sum(case when transaction_date >= ? and quantity_change < 0 then -quantity_change else 0 end) as removed_count,
            sum(case when transaction_date >= ? and value_change < 0 then -value_change else 0 end) as removed_value',
            array_fill(0, 6, $start)
        )->groupBy('group_code')->get()->keyBy(fn ($row) => (string) $row->group_code);

        $rows = collect(BmdAsset::GROUPS)->when($totals->has(''), fn ($groups) => $groups->put('', 'Belum digolongkan'))
            ->map(fn ($label, $code) => ['code' => $code, 'label' => $label] + collect(['opening_count', 'opening_value', 'added_count', 'added_value', 'removed_count', 'removed_value'])
                ->mapWithKeys(fn ($column) => [$column => (float) ($totals->get($code)->{$column} ?? 0)])->all());

        return view('admin.barang-daerah.reports.index', [
            'rows' => $rows->values(), 'year' => $year, 'semester' => $semester, 'end' => Carbon::parse($end),
            'conditions' => BmdAsset::where('bmd_status', '!=', 'deleted')->selectRaw('`condition` as code, is_capitalized, count(*) as total, sum(acquisition_value) as value')
                ->groupBy('condition', 'is_capitalized')->get(),
        ]);
    }

    /** Kartu Inventaris Ruangan: barang yang berada dalam satu ruangan. */
    public function roomCard(Request $request): View
    {
        $room = Room::find($request->integer('room'));

        return view('admin.barang-daerah.reports.room-card', [
            'rooms' => Room::orderBy('name')->get(),
            'itemCounts' => BmdAsset::where('bmd_status', 'active')->whereNotNull('room_id')->selectRaw('room_id, count(*) as total')->groupBy('room_id')->pluck('total', 'room_id'),
            'room' => $room,
            'items' => $room ? BmdAsset::where('bmd_status', 'active')->where('room_id', $room->id)->orderBy('item_code')->orderBy('bmd_code')->get() : collect(),
        ]);
    }

    /** Daftar BMD yang belum dihapuskan, bisa dibuka di Excel. */
    public function export(Request $request): StreamedResponse
    {
        $group = isset(BmdAsset::GROUPS[$request->query('group')]) ? $request->query('group') : null;

        return response()->streamDownload(function () use ($group) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIBAR', 'Golongan', 'Kode Barang', 'Nama Barang', 'Spesifikasi', 'Cara Perolehan', 'Tanggal Perolehan', 'Dokumen', 'Nilai', 'Intra/Ekstra', 'Kondisi', 'Status', 'Unit', 'Ruangan', 'Pemakai'], ';', '"', '');
            BmdAsset::with(['unit', 'room'])->where('bmd_status', '!=', 'deleted')->when($group, fn ($q) => $q->where('group_code', $group))
                ->chunkById(500, function ($assets) use ($out) {
                    foreach ($assets as $asset) {
                        $labels = BmdAsset::DETAIL_FIELDS[$asset->group_code] ?? [];
                        fputcsv($out, array_map($this->safeCell(...), [
                            $asset->bmd_code, $asset->groupLabel(), $asset->item_code, $asset->name,
                            collect($asset->details)->map(fn ($value, $key) => ($labels[$key] ?? $key).': '.$value)->implode(', '),
                            BmdAsset::ACQUISITION_METHODS[$asset->acquisition_method] ?? '', $asset->acquired_on?->format('d/m/Y') ?? $asset->year_acquired,
                            $asset->acquisition_document, (string) (float) $asset->acquisition_value,
                            match ($asset->is_capitalized) {
                                true => 'Intrakomptabel', false => 'Ekstrakomptabel', default => ''
                            },
                            $asset->conditionLabel(), $asset->statusLabel(), $asset->unit?->name, $asset->room?->name, $asset->holder_name,
                        ]), ';', '"', '');
                    }
                });
            fclose($out);
        }, 'daftar-bmd-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Teks yang diawali tanda rumus tidak boleh dijalankan Excel. */
    private function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
