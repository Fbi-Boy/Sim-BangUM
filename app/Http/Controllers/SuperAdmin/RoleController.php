<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\ActivityLogger;
use App\Support\RequestMenus;
use App\Support\RoleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Role dan menunya ditentukan di aplikasi. Di sini Super Admin mengatur nama, penjelasan, dan status pakainya. */
class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');

        return view('super-admin.roles.index', [
            'roles' => Role::withCount('users')
                ->when(in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('is_active', $status === 'active'))
                ->searchSimbu(['name', 'code', 'description'])->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(['active' => Role::where('is_active', true)->count(), 'inactive' => Role::where('is_active', false)->count()]),
            'emptyCount' => Role::doesntHave('users')->count(),
            'modules' => RoleCatalog::modules(),
        ]);
    }

    public function edit(Role $role): View
    {
        return view('super-admin.roles.edit', [
            'role' => $role,
            'holders' => $role->users()->orderBy('name')->paginateSimbu(),
            'modules' => RoleCatalog::modules()[$role->code] ?? [],
            'requests' => RoleCatalog::isKnown($role->code) ? RequestMenus::labelsFor($role->code) : [],
            'deletable' => $this->isDeletable($role),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:100|unique:roles,name,'.$role->id, 'description' => 'required|string|max:300', 'is_active' => 'required|boolean'], ['name.unique' => 'Nama role ini sudah dipakai.']);
        if ($role->code === 'super_admin' && ! $data['is_active']) {
            return back()->withInput()->with('error', 'Role Super Admin tidak bisa dinonaktifkan.');
        }
        $before = $role->only(array_keys($data));
        $role->update($data);
        if ($role->wasChanged()) {
            ActivityLogger::log('role.updated', $role, 'Role '.$role->name, $before, $role->only(array_keys($data)));
        }

        return redirect()->route('super-admin.roles.index')->with('success', 'Role '.$role->name.' disimpan.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (! $this->isDeletable($role)) {
            return back()->with('error', 'Role yang dipakai aplikasi atau pernah dipegang pengguna tidak bisa dihapus.');
        }
        ActivityLogger::log('role.deleted', $role, 'Role '.$role->name);
        $role->delete();

        return redirect()->route('super-admin.roles.index')->with('success', 'Role dihapus.');
    }

    private function isDeletable(Role $role): bool
    {
        return ! RoleCatalog::isKnown($role->code) && ! DB::table('user_roles')->where('role_id', $role->id)->exists();
    }
}
