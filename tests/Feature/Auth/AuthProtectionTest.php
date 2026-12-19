<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $code, bool $active = true): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => $active]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    public function test_account_without_active_role_cannot_use_the_application(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertForbidden()->assertSee('menunggu aktivasi');
        $this->get(route('pegawai.vehicle-requests.create'))->assertForbidden();
        $this->actingAs($this->userWithRole('lama', false))->get('/dashboard')->assertForbidden();
        $this->actingAs($this->userWithRole('pegawai'))->get('/dashboard')->assertOk();
    }

    public function test_login_is_locked_after_five_failures_and_recorded_without_password(): void
    {
        $user = $this->userWithRole('pegawai');
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'tebakan-rahasia']);
        }
        foreach (range(1, 2) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        }
        $this->assertGuest();
        $this->assertSame(5, ActivityLog::where('action', 'auth.failed')->count());
        $this->assertSame(1, ActivityLog::where('action', 'auth.lockout')->count());
        $this->assertStringNotContainsString('tebakan-rahasia', ActivityLog::all()->toJson());

        $this->travel(6)->minutes();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'actor_user_id' => $user->id]);
    }

    public function test_guessing_across_many_accounts_is_locked_per_ip(): void
    {
        $user = $this->userWithRole('pegawai');
        foreach (range(1, 30) as $i) {
            $this->post('/login', ['email' => "orang{$i}@example.com", 'password' => 'salah']);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_forgot_password_does_not_reveal_registered_emails(): void
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => User::factory()->create()->email])->assertSessionHasNoErrors();
        $message = session('status');
        $this->post('/forgot-password', ['email' => 'tidak-ada@example.com'])->assertSessionHasNoErrors();

        $this->assertNotEmpty($message);
        $this->assertSame($message, session('status'));
    }

    public function test_weak_passwords_are_rejected_with_indonesian_messages(): void
    {
        $user = $this->userWithRole('pegawai');
        $this->actingAs($user)->get(route('password.edit'))->assertOk();
        $cases = [
            'Pendek1' => 'Password minimal 10 karakter.',
            'hurufkecilsaja1' => 'Password harus berisi huruf besar dan huruf kecil.',
            'TanpaAngkaSama' => 'Password harus berisi angka.',
        ];
        foreach ($cases as $weak => $message) {
            $this->put('/password', ['current_password' => 'password', 'password' => $weak, 'password_confirmation' => $weak])
                ->assertSessionHasErrorsIn('updatePassword', ['password' => $message]);
        }
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_changing_password_logs_out_other_devices(): void
    {
        $user = $this->userWithRole('pegawai');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')->assertOk();

        // Perangkat lain mengganti password.
        User::find($user->id)->update(['password' => 'Sandi-Baru-2026']);
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_device_that_changes_the_password_stays_logged_in(): void
    {
        $user = $this->userWithRole('pegawai');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->put('/password', ['current_password' => 'password', 'password' => 'Sandi-Baru-2026', 'password_confirmation' => 'Sandi-Baru-2026'])
            ->assertSessionHas('success');
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertOk();
    }

    public function test_changing_roles_requires_password_confirmation_and_protects_own_super_admin(): void
    {
        $admin = $this->userWithRole('super_admin');
        $target = $this->userWithRole('pegawai');
        $pegawaiRole = Role::where('code', 'pegawai')->value('id');
        $superAdminRole = Role::where('code', 'super_admin')->value('id');
        $this->actingAs($admin)->get(route('super-admin.users.edit', $target))->assertRedirect(route('password.confirm'));
        $save = fn (User $user, array $roles) => $this->put(route('super-admin.users.update', $user), ['name' => $user->name, 'email' => $user->email, 'roles' => $roles, 'grant_reason' => 'SK 1']);
        $save($target, [])->assertRedirect(route('password.confirm'));
        $this->assertTrue($target->hasRole('pegawai'));

        $this->post('/confirm-password', ['password' => 'password'])->assertSessionHasNoErrors();
        $save($admin, [$pegawaiRole])->assertSessionHasErrors('roles');
        $this->assertTrue($admin->hasRole('super_admin'));

        $save($target, [$superAdminRole])->assertSessionHas('success');
        $this->assertTrue($target->hasRole('super_admin'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.roles-updated', 'actor_user_id' => $admin->id]);
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $response = $this->actingAs($this->userWithRole('pegawai'))->get('/dashboard');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
