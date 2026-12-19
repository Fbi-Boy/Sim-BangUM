<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'employee_number', 'position', 'must_change_password', 'password_changed_at', 'last_login_at', 'deactivated_at',
        'photo_path', 'phone', 'gender', 'birth_place', 'birth_date', 'address', 'bio', 'must_complete_profile'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'birth_date' => 'date',
            'must_complete_profile' => 'boolean',
        ];
    }

    const STATUS_LABELS = ['active' => 'Aktif', 'waiting' => 'Tanpa Akses', 'inactive' => 'Nonaktif'];

    const GENDER_LABELS = ['male' => 'Laki-laki', 'female' => 'Perempuan'];

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('password')) {
                $user->password_changed_at = now();
            }
        });
    }

    /** "waiting": akun belum diberi role, atau semua role-nya sudah berakhir. */
    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            'active' => $query->whereNull('deactivated_at')->whereHas('roles', fn ($q) => self::currentlyValid($q)),
            'waiting' => $query->whereNull('deactivated_at')->whereDoesntHave('roles', fn ($q) => self::currentlyValid($q)),
            'inactive' => $query->whereNotNull('deactivated_at'),
            default => $query,
        };
    }

    public function status(): string
    {
        return $this->deactivated_at ? 'inactive' : ($this->hasActiveRole() ? 'active' : 'waiting');
    }

    /** Nama berkas ikut di alamat supaya foto baru langsung tampil. */
    public function photoUrl(): ?string
    {
        return $this->photo_path ? route('profile.photo', ['user' => $this, 'v' => substr(md5($this->photo_path), 0, 8)]) : null;
    }

    /** Password sementara dari admin, atau password yang sudah melewati masa berlaku. */
    public function needsNewPassword(): bool
    {
        $days = (int) config('auth.password_max_days');

        return $this->must_change_password || ($days > 0 && $this->password_changed_at?->copy()->addDays($days)->isPast());
    }

    /**
     * Ubah role tanpa menghapus riwayat: role yang dilepas ditandai dicabut beserta siapa yang mencabutnya.
     *
     * @param  array<int, ?string>  $grants  id role => tanggal berakhir
     */
    public function changeRoles(array $grants, User $by, string $reason): void
    {
        foreach ($this->roles()->get() as $role) {
            $pivot = DB::table('user_roles')->where('user_id', $this->id)->where('role_id', $role->id)->whereNull('revoked_at');
            if (! array_key_exists($role->id, $grants)) {
                $pivot->update(['revoked_at' => now(), 'revoked_by' => $by->id, 'updated_at' => now()]);

                continue;
            }
            $until = $grants[$role->id] ? Carbon::parse($grants[$role->id])->endOfDay() : null;
            if (($role->pivot->valid_until ? Carbon::parse($role->pivot->valid_until)->toDateString() : null) !== $until?->toDateString()) {
                $pivot->update(['valid_until' => $until, 'granted_by' => $by->id, 'grant_reason' => $reason, 'updated_at' => now()]);
            }
            unset($grants[$role->id]);
        }
        foreach ($grants as $roleId => $until) {
            $this->roles()->attach($roleId, ['valid_from' => now(), 'valid_until' => $until ? Carbon::parse($until)->endOfDay() : null, 'granted_by' => $by->id, 'grant_reason' => $reason, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->unsetRelation('roles');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['scope_unit_id', 'valid_from', 'valid_until', 'revoked_at'])
            ->wherePivotNull('revoked_at');
    }

    public function driverLicense(): HasOne
    {
        return $this->hasOne(DriverLicense::class);
    }

    public function drivingAssignments(): HasMany
    {
        return $this->hasMany(VehicleAssignment::class, 'driver_user_id');
    }

    /** Role yang aktif dan masih dalam masa berlaku. */
    private function activeRoles()
    {
        return self::currentlyValid($this->roles());
    }

    private static function currentlyValid($query)
    {
        return $query->where('roles.is_active', true)
            ->where('user_roles.valid_from', '<=', now())
            ->where(fn ($q) => $q->whereNull('user_roles.valid_until')->orWhere('user_roles.valid_until', '>=', now()));
    }

    public function hasRole(string $code): bool
    {
        return $this->activeRoles()->where('code', $code)->exists();
    }

    /** @return Collection<int, string> */
    public function activeRoleCodes(): Collection
    {
        return $this->activeRoles()->pluck('code');
    }

    public function hasActiveRole(): bool
    {
        return $this->activeRoles()->exists();
    }

    public function hasAnyRole(array $codes): bool
    {
        foreach ($codes as $code) {
            if ($this->hasRole($code)) {
                return true;
            }
        }

        return false;
    }
}
