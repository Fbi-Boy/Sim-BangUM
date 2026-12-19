<?php

namespace App\Http\Controllers\Admin\Kendaraan;

use App\Http\Controllers\Controller;
use App\Models\DriverLicense;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function index(Request $request): View
    {
        $soon = now()->addDays(30)->toDateString();
        $all = fn (?string $license = null) => User::whereHas('roles', fn ($q) => $q->where('code', 'pengemudi'))
            ->when($license === 'missing', fn ($q) => $q->whereDoesntHave('driverLicense'))
            ->when($license === 'valid', fn ($q) => $q->whereHas('driverLicense', fn ($q) => $q->whereDate('expires_on', '>', $soon)))
            ->when($license === 'expiring', fn ($q) => $q->whereHas('driverLicense', fn ($q) => $q->whereDate('expires_on', '>=', today())->whereDate('expires_on', '<=', $soon)))
            ->when($license === 'expired', fn ($q) => $q->whereHas('driverLicense', fn ($q) => $q->whereDate('expires_on', '<', today())));
        $drivers = $all($request->string('status')->toString())
            ->searchSimbu(['name', 'driverLicense.license_number'])
            ->with(['driverLicense', 'drivingAssignments' => fn ($q) => $q->released()->whereIn('status', ['assigned', 'confirmed', 'departed'])->with(['request', 'vehicle'])->orderBy('planned_start_at')])
            ->withCount(['drivingAssignments as trips_count' => fn ($q) => $q->where('status', 'returned')->whereYear('actual_end_at', now()->year)])
            ->orderBy('name')->paginateSimbu();

        return view('admin.kendaraan.drivers.index', [
            'drivers' => $drivers,
            'editing' => $drivers->firstWhere('id', (int) $request->query('edit')),
            'counts' => collect(['valid', 'expiring', 'expired', 'missing'])->mapWithKeys(fn ($license) => [$license => $all($license)->count()]),
        ]);
    }

    public function update(Request $request, User $driver): RedirectResponse
    {
        abort_unless($driver->hasRole('pengemudi'), 404);
        $data = $request->validate([
            'license_type' => ['required', Rule::in(DriverLicense::TYPES)],
            'license_number' => 'required|string|max:50',
            'expires_on' => 'required|date',
        ]);
        $driver->driverLicense()->updateOrCreate([], $data);
        ActivityLogger::log('driver.license.updated', $driver, 'Data SIM diperbarui: '.$driver->name);

        return redirect()->route('admin.kendaraan.drivers.index')->with('success', 'Data SIM disimpan.');
    }
}
