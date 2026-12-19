<?php

namespace App\Support;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleRequest;
use Illuminate\Database\Eloquent\Collection;

/** Memeriksa apakah kendaraan dan pengemudi bisa dipakai untuk satu permohonan. */
class VehicleSchedule
{
    /** @var Collection<int, VehicleAssignment> */
    private Collection $overlapping;

    public function __construct(private VehicleRequest $request)
    {
        $this->overlapping = VehicleAssignment::with('request')
            ->where('vehicle_request_id', '!=', $request->id)
            ->whereIn('status', ['assigned', 'confirmed', 'departed'])
            ->whereHas('request', fn ($q) => $q->where('status', 'assigned'))
            ->where('planned_start_at', '<', $request->ends_at)
            ->where('planned_end_at', '>', $request->starts_at)
            ->get();
    }

    public function vehicleProblem(Vehicle $vehicle): ?string
    {
        if (in_array($vehicle->status, ['maintenance', 'retired'], true)) {
            return $vehicle->statusLabel();
        }
        if ($vehicle->category !== 'operational') {
            return Vehicle::CATEGORY_LABELS[$vehicle->category];
        }
        if ($vehicle->passenger_capacity && $this->request->passenger_count > $vehicle->passenger_capacity) {
            return "Kapasitas hanya {$vehicle->passenger_capacity} orang";
        }
        if ($vehicle->stnk_expires_on?->lt($this->request->ends_at->copy()->startOfDay())) {
            return 'STNK habis '.$vehicle->stnk_expires_on->format('d/m/Y');
        }

        return $this->clash('vehicle_id', $vehicle->id);
    }

    public function driverProblem(User $driver): ?string
    {
        if (! $driver->hasRole('pengemudi')) {
            return 'Bukan pengemudi aktif';
        }
        if ($driver->driverLicense?->expires_on->lt($this->request->ends_at->copy()->startOfDay())) {
            return 'SIM habis '.$driver->driverLicense->expires_on->format('d/m/Y');
        }

        return $this->clash('driver_user_id', $driver->id);
    }

    private function clash(string $column, int $id): ?string
    {
        $other = $this->overlapping->firstWhere($column, $id);

        return $other ? 'Sudah punya tugas lain pada jadwal itu ('.$other->request->request_number.')' : null;
    }
}
