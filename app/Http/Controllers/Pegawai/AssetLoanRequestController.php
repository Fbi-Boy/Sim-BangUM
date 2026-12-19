<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Support\RequestDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetLoanRequestController extends Controller
{
    public function index(Request $request)
    {
        $mine = fn () => AssetLoan::where('requester_user_id', auth()->id());

        return view('pegawai.asset-loans.index', [
            'loans' => $mine()->with(['asset', 'documents'])->withStatus($request->string('status')->toString())
                ->searchSimbu(['loan_number', 'asset.name'])->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(AssetLoan::STATUS_LABELS)->map(fn ($label, $status) => $mine()->withStatus($status)->count()),
        ]);
    }

    public function create()
    {
        $assets = Asset::where('status', 'available')->orderBy('name')->get();

        return view('pegawai.asset-loans.create', compact('assets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => 'required|exists:assets,id',
            'starts_at' => 'required|date|after_or_equal:today',
            'expected_return_at' => 'required|date|after:starts_at',
            'purpose' => 'required|string',
        ]);
        RequestDocuments::validate($request);
        $asset = Asset::findOrFail($data['asset_id']);
        if ($asset->status !== 'available') {
            return back()->withErrors(['asset_id' => 'Aset tidak tersedia.'])->withInput();
        }
        $year = now()->year;
        $seq = (AssetLoan::whereYear('created_at', $year)->count() ?? 0) + 1;
        $data['loan_number'] = "LOAN-{$year}-".str_pad($seq, 4, '0', STR_PAD_LEFT);
        $data['requester_user_id'] = auth()->id();
        $data['status'] = 'submitted';
        DB::transaction(fn () => RequestDocuments::store(AssetLoan::create($data), $request));

        return redirect()->route('pegawai.asset-loans.index')->with('success', 'Pengajuan terkirim.');
    }

    public function show(AssetLoan $assetLoan)
    {
        return redirect()->route('pegawai.asset-loans.index');
    }
}
