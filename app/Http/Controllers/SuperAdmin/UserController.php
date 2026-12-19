<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\PasswordPolicy;
use App\Support\RoleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $role = (string) $request->query('role');

        return view('super-admin.users.index', [
            'users' => User::with('roles')->withStatus($request->query('status'))
                ->when($role !== '', fn ($q) => $q->whereHas('roles', fn ($q) => $q->where('code', $role)))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('employee_number', 'like', "%{$term}%")->orWhere('position', 'like', "%{$term}%")))
                ->latest()->latest('id')->paginateSimbu(),
            'counts' => collect(User::STATUS_LABELS)->map(fn ($label, $key) => User::withStatus($key)->count()),
            'roles' => Role::orderBy('name')->get(['code', 'name']),
        ]);
    }

    public function create(): View
    {
        return $this->form(new User);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $grants = $this->grants($request);
        if (! $grants) {
            throw ValidationException::withMessages(['roles' => 'Pilih minimal satu role.']);
        }
        $this->checkRoles($request, $grants);
        $password = PasswordPolicy::temporary();

        $user = DB::transaction(function () use ($request, $data, $grants, $password) {
            $user = User::create($data + ['password' => $password, 'must_change_password' => true, 'must_complete_profile' => true]);
            $user->changeRoles($grants, $request->user(), $request->input('grant_reason'));
            ActivityLogger::log('user.created', $user, 'Membuat akun '.$user->name, null, ['email' => $user->email, 'roles' => $user->roles()->pluck('code')->all()]);

            return $user;
        });

        return $this->showPassword($user, $password, 'Akun dibuat.');
    }

    public function edit(User $user): View
    {
        return $this->form($user->load('roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request);
        $grants = $this->grants($request);
        $current = $user->roles()->get()->mapWithKeys(fn ($role) => [$role->id => $role->pivot->valid_until ? substr($role->pivot->valid_until, 0, 10) : null])->all();
        $rolesChanged = ! $user->deactivated_at && collect($grants)->sortKeys()->all() !== collect($current)->sortKeys()->all();
        if ($rolesChanged) {
            $superAdmin = Role::where('code', 'super_admin')->value('id');
            if ($user->is($request->user()) && (! array_key_exists($superAdmin, $grants) || $grants[$superAdmin])) {
                throw ValidationException::withMessages(['roles' => 'Anda tidak bisa mencabut atau membatasi role Super Admin dari akun sendiri.']);
            }
            $this->checkRoles($request, $grants);
        }

        DB::transaction(function () use ($request, $user, $data, $grants, $rolesChanged) {
            $before = $user->only(array_keys($data));
            $user->update($data);
            if ($user->wasChanged(array_keys($data))) {
                ActivityLogger::log('user.updated', $user, 'Data akun '.$user->name, $before, $user->only(array_keys($data)));
            }
            if ($rolesChanged) {
                $roles = $user->roles()->pluck('code')->all();
                $user->changeRoles($grants, $request->user(), $request->input('grant_reason'));
                ActivityLogger::log('user.roles-updated', $user, 'Role '.$user->name.'. Dasar: '.$request->input('grant_reason'), ['roles' => $roles], ['roles' => $user->roles()->pluck('code')->all()]);
            }
        });

        return redirect()->route('super-admin.users.index')->with('success', 'Akun '.$user->name.' disimpan.');
    }

    /** Membuat password sementara. Perangkat yang masih masuk ikut keluar karena passwordnya berubah. */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Ganti password Anda sendiri lewat menu Ganti Password.');
        }
        if ($user->deactivated_at) {
            return back()->with('error', 'Aktifkan akunnya dulu.');
        }
        $password = PasswordPolicy::temporary();
        $user->forceFill(['password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        ActivityLogger::log('user.password-reset', $user, 'Password sementara untuk '.$user->name);

        return $this->showPassword($user, $password, 'Password direset.');
    }

    /** Untuk pegawai yang pindah atau pensiun. Akun tidak dihapus supaya riwayat pekerjaannya tetap utuh. */
    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }
        if ($user->deactivated_at) {
            return back()->with('error', 'Akun ini sudah nonaktif.');
        }
        DB::transaction(function () use ($request, $user, $data) {
            $roles = $user->roles()->pluck('code')->all();
            $user->changeRoles([], $request->user(), $data['reason']);
            $user->forceFill(['deactivated_at' => now(), 'remember_token' => Str::random(60)])->save();
            ActivityLogger::log('user.deactivated', $user, $user->name.'. Alasan: '.$data['reason'], ['roles' => $roles], ['roles' => []]);
        });

        return back()->with('success', 'Akun '.$user->name.' dinonaktifkan dan semua role dicabut.');
    }

    public function activate(User $user): RedirectResponse
    {
        if (! $user->deactivated_at) {
            return back()->with('error', 'Akun ini tidak nonaktif.');
        }
        $user->update(['deactivated_at' => null]);
        ActivityLogger::log('user.activated', $user, $user->name);

        return redirect()->route('super-admin.users.edit', $user)->with('success', 'Akun aktif lagi. Pilih role-nya supaya bisa dipakai.');
    }

    private function form(User $user): View
    {
        return view('super-admin.users.form', [
            'user' => $user,
            'roles' => Role::where('is_active', true)->whereIn('code', array_keys(RoleCatalog::DESCRIPTIONS))->orderBy('name')->get()->concat($user->roles)->unique('id'),
            'history' => $user->exists ? DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->leftJoin('users as givers', 'givers.id', '=', 'user_roles.granted_by')
                ->where('user_roles.user_id', $user->id)->latest('user_roles.id')->limit(10)
                ->get(['roles.name', 'user_roles.valid_from', 'user_roles.valid_until', 'user_roles.revoked_at', 'user_roles.grant_reason', 'givers.name as giver']) : collect(),
        ]);
    }

    /** Password sementara hanya ditampilkan sekali dan tidak masuk log. */
    private function showPassword(User $user, string $password, string $message): RedirectResponse
    {
        return redirect()->route('super-admin.users.edit', $user)->with('success', $message)->with('temporary_password', $password);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $user = $request->route('user');
        $request->merge(['email' => Str::lower(trim((string) $request->input('email'))), 'employee_number' => preg_replace('/\s+/', '', (string) $request->input('employee_number')) ?: null]);

        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'employee_number' => ['nullable', 'digits_between:8,20', Rule::unique('users')->ignore($user)],
            'position' => 'nullable|string|max:150',
        ], ['email.unique' => 'Email ini sudah dipakai akun lain.', 'employee_number.unique' => 'NIP ini sudah dipakai akun lain.', 'employee_number.digits_between' => 'NIP hanya berisi angka, 8 sampai 20 digit.']);
    }

    /** @return array<int, ?string> id role => tanggal berakhir */
    private function grants(Request $request): array
    {
        $request->validate([
            'roles' => 'array', 'roles.*' => 'integer|exists:roles,id',
            'valid_until' => 'array', 'valid_until.*' => 'nullable|date|after_or_equal:today',
            'grant_reason' => 'nullable|string|max:255',
        ], ['valid_until.*.after_or_equal' => 'Tanggal berakhir role tidak boleh sudah lewat.']);

        return collect($request->input('roles', []))->mapWithKeys(fn ($id) => [(int) $id => $request->input("valid_until.{$id}") ?: null])->all();
    }

    /** @param  array<int, ?string>  $grants */
    private function checkRoles(Request $request, array $grants): void
    {
        $request->validate(['grant_reason' => 'required'], ['grant_reason.required' => 'Isi dasar pemberian role, misalnya nomor SK.']);
        if ($conflict = RoleCatalog::conflict(Role::whereKey(array_keys($grants))->pluck('code')->all())) {
            throw ValidationException::withMessages(['roles' => $conflict]);
        }
    }
}
