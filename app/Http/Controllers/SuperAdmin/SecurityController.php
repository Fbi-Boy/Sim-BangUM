<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BlockedIp;
use App\Models\SecurityThreat;
use App\Support\ActivityLogger;
use App\Support\SecurityPosture;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function index(Request $request): View
    {
        return view('super-admin.security.index', [
            'threats' => SecurityThreat::with('user')
                ->when(array_key_exists((string) $request->query('status'), SecurityThreat::STATUSES), fn ($q) => $q->where('status', $request->query('status')))
                ->when(array_key_exists((string) $request->query('severity'), SecurityThreat::SEVERITIES), fn ($q) => $q->where('severity', $request->query('severity')))
                ->when(array_key_exists((string) $request->query('type'), SecurityThreat::TYPES), fn ($q) => $q->where('type', $request->query('type')))
                ->searchSimbu(['ip_address', 'user.name', 'user.email'])->latest('last_seen_at')->latest('id')->paginateSimbu(),
            'counts' => collect(SecurityThreat::STATUSES)->map(fn ($label, $status) => SecurityThreat::where('status', $status)->count()),
            'checks' => SecurityPosture::checks(),
            'blocked' => BlockedIp::active()->latest()->latest('id')->get(),
        ]);
    }

    public function show(SecurityThreat $threat): View
    {
        return view('super-admin.security.show', [
            'threat' => $threat->load(['user', 'handler']),
            'block' => BlockedIp::active()->firstWhere('ip_address', $threat->ip_address),
            'activity' => ActivityLog::with('actor')->where('ip_address', $threat->ip_address)->whereBetween('created_at', [$threat->first_seen_at->copy()->subHour(), $threat->last_seen_at->copy()->addHour()])->latest('created_at')->latest('id')->limit(10)->get(),
        ]);
    }

    public function update(Request $request, SecurityThreat $threat): RedirectResponse
    {
        if ($threat->isResolved()) {
            return back()->with('error', 'Kejadian ini sudah ditutup.');
        }
        $data = $request->validate([
            'status' => ['required', Rule::in(['incident', 'handled', 'false_alarm'])],
            'handling_note' => 'required|string|max:1000',
            'impact' => [Rule::requiredIf($request->input('status') === 'incident' || ($threat->status === 'incident' && $request->input('status') === 'handled')), 'nullable', 'string', 'max:1000'],
        ], ['handling_note.required' => 'Tulis hasil pemeriksaan atau tindakannya.', 'impact.required' => 'Tulis dampaknya, misalnya akun atau data yang terkena.']);
        $before = $threat->only(['status', 'impact', 'handling_note']);
        $threat->update($data + ['handled_by' => $request->user()->id, 'handled_at' => now()]);
        ActivityLogger::log('security.'.$data['status'], $threat, $threat->label().' dari '.($threat->ip_address ?? '-'), $before, $threat->only(array_keys($before)));

        return back()->with('success', 'Status disimpan: '.SecurityThreat::STATUSES[$threat->status].'.');
    }

    /** Isi minimal laporan mengikuti Peraturan BSSN 1/2024 Pasal 15 ayat (4). */
    public function report(SecurityThreat $threat): View
    {
        abort_unless($threat->impact, 404);

        return view('super-admin.security.report', ['threat' => $threat->load(['user', 'handler'])]);
    }

    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate(['ip_address' => 'required|ip', 'reason' => 'required|string|max:255', 'hours' => ['required', Rule::in(array_keys(BlockedIp::DURATIONS))]], ['ip_address.ip' => 'Alamat IP tidak valid.']);
        if ($data['ip_address'] === $request->ip()) {
            return back()->with('error', 'Ini alamat IP yang sedang Anda pakai. Kalau diblokir, Anda ikut terkunci.');
        }
        $block = BlockedIp::updateOrCreate(['ip_address' => $data['ip_address']], ['reason' => $data['reason'], 'blocked_by' => $request->user()->id, 'expires_at' => (int) $data['hours'] ? now()->addHours((int) $data['hours']) : null]);
        ActivityLogger::log('security.blocked', $block, $block->ip_address.' selama '.BlockedIp::DURATIONS[(int) $data['hours']].'. Alasan: '.$block->reason);

        return back()->with('success', 'Alamat '.$block->ip_address.' diblokir.');
    }

    public function unblock(BlockedIp $blockedIp): RedirectResponse
    {
        ActivityLogger::log('security.unblocked', $blockedIp, $blockedIp->ip_address);
        $blockedIp->delete();

        return back()->with('success', 'Blokir '.$blockedIp->ip_address.' dibuka.');
    }
}
