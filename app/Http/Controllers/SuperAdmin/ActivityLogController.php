<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        return view('super-admin.activity-log.index', [
            'logs' => ActivityLog::with('actor')->filtered($this->filters($request))->latest('created_at')->latest('id')->paginateSimbu(),
            'totalCount' => ActivityLog::count(),
            'todayCount' => ActivityLog::where('created_at', '>=', today())->count(),
            'activeUsersToday' => ActivityLog::where('created_at', '>=', today())->whereNotNull('actor_user_id')->distinct()->count('actor_user_id'),
            'failedToday' => ActivityLog::whereIn('action', ['auth.failed', 'auth.lockout'])->where('created_at', '>=', today())->count(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        ActivityLogger::log('log.exported', null, 'Filter: '.(collect($filters)->filter()->map(fn ($value, $key) => "{$key}={$value}")->join(', ') ?: 'semua'));

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Waktu', 'Pengguna', 'Email', 'Bagian', 'Aksi', 'Kode', 'Keterangan', 'Perubahan', 'IP', 'Perangkat'], escape: '');
            foreach (ActivityLog::with('actor')->filtered($filters)->lazyByIdDesc(500) as $log) {
                $row = [$log->created_at->format('Y-m-d H:i:s'), $log->actorName(), $log->actor?->email, $log->moduleLabel(), $log->verb(), $log->action, $log->description,
                    collect($log->changes())->map(fn ($pair, $key) => "{$key}: {$pair[0]} > {$pair[1]}")->join('; '), $log->ip_address, $log->user_agent];
                // Awalan rumus dinetralkan supaya tidak dijalankan Excel.
                fputcsv($out, array_map(fn ($cell) => preg_match('/^[=+\-@\t\r]/', (string) $cell) ? "'".$cell : $cell, $row), escape: '');
            }
            fclose($out);
        }, 'audit-log-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** @return array<string, ?string> */
    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:100',
            'module' => ['nullable', Rule::in(array_keys(ActivityLog::MODULES))],
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ], ['to.after_or_equal' => 'Tanggal akhir harus setelah tanggal awal.']);
    }
}
