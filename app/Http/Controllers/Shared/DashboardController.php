<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Support\DispositionSummary;
use App\Support\RoleDashboard;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $roles = $user->activeRoleCodes();
        foreach (array_keys(RoleDashboard::ROLES) as $role) {
            if ($roles->contains($role)) {
                return view('dashboard.main', [
                    'dash' => RoleDashboard::for($user, $role),
                    'dispositionNotifs' => DispositionSummary::notifications(DispositionSummary::pending($user)),
                ]);
            }
        }

        abort(403, 'Role Anda belum memiliki dashboard.');
    }
}
