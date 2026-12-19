<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Support\PasswordPolicy;
use App\Support\RoleCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = $this->userWithRole('super_admin');
        $this->asAdmin();
    }

    private function role(string $code): Role
    {
        return Role::firstOrCreate(['code' => $code], ['name' => 'Role '.$code, 'is_active' => true]);
    }

    private function userWithRole(string $code): User
    {
        $user = User::factory()->create();
        $user->roles()->attach($this->role($code)->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function asAdmin(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function save(User $user, array $roles, array $extra = [])
    {
        return $this->put(route('super-admin.users.update', $user), $extra + ['name' => $user->name, 'email' => $user->email, 'roles' => array_map(fn ($code) => $this->role($code)->id, $roles), 'grant_reason' => 'SK 12/2026']);
    }

    public function test_new_account_must_replace_its_temporary_password(): void
    {
        $data = ['name' => 'Sari Utami', 'email' => 'Sari@Example.com', 'employee_number' => '19900101 201501 2 001', 'position' => 'Staf'];
        $this->post(route('super-admin.users.store'), $data)->assertSessionHasErrors('roles');
        $this->post(route('super-admin.users.store'), $data + ['roles' => [$this->role('pegawai')->id]])->assertSessionHasErrors('grant_reason');
        $this->post(route('super-admin.users.store'), $data + ['roles' => [$this->role('pegawai')->id], 'grant_reason' => 'SK 1'])->assertSessionHasNoErrors();

        $password = session('temporary_password');
        $user = User::firstWhere('email', 'sari@example.com');
        $this->assertTrue(Validator::make(['password' => $password], ['password' => PasswordPolicy::rule()])->passes());
        $this->assertSame('199001012015012001', $user->employee_number);
        $this->assertStringNotContainsString($password, ActivityLog::all()->toJson());
        $this->get(route('super-admin.users.edit', $user))->assertOk()->assertSee($password);
        $this->get(route('super-admin.users.edit', $user))->assertDontSee($password);

        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => $password])->assertRedirect();
        $this->get('/dashboard')->assertRedirect(route('password.edit'));
        $this->get(route('password.edit'))->assertOk()->assertSee('password sementara');
        $this->put('/password', ['current_password' => $password, 'password' => 'Sandi-Baru-2026', 'password_confirmation' => 'Sandi-Baru-2026'])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
        $this->get('/dashboard')->assertRedirect(route('profile.edit'));
        $user->update(['must_complete_profile' => false]);
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard')->assertOk();
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->travel(181)->days();
        $this->get('/dashboard')->assertRedirect(route('password.edit'));
    }

    public function test_deactivated_account_is_logged_out_and_keeps_its_history(): void
    {
        $user = $this->userWithRole('pegawai');
        $this->post(route('super-admin.users.deactivate', $this->admin), ['reason' => 'Coba'])->assertSessionHas('error');
        $this->post(route('super-admin.users.deactivate', $user), ['reason' => 'Pensiun'])->assertSessionHas('success');
        $this->assertFalse($user->fresh()->hasActiveRole());
        $this->assertDatabaseHas('user_roles', ['user_id' => $user->id, 'revoked_by' => $this->admin->id]);
        $this->get(route('super-admin.users.index', ['status' => 'inactive']))->assertOk()->assertSee($user->email);

        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');

        $this->asAdmin();
        $this->post(route('super-admin.users.reset-password', $user))->assertSessionHas('error');
        $this->post(route('super-admin.users.activate', $user))->assertRedirect(route('super-admin.users.edit', $user));
        $this->assertSame('waiting', $user->fresh()->status());
        $this->save($user->fresh(), ['pegawai'])->assertSessionHasNoErrors();
        $this->assertSame('active', $user->fresh()->status());
        $this->assertSame(2, DB::table('user_roles')->where('user_id', $user->id)->count());
    }

    public function test_role_changes_need_a_basis_expire_and_respect_separation_of_duties(): void
    {
        $user = $this->userWithRole('pegawai');
        $this->save($user, ['pegawai'], ['grant_reason' => null, 'position' => 'Analis'])->assertSessionHasNoErrors();
        $this->assertSame('Analis', $user->fresh()->position);
        $this->save($user, ['kasubbag'], ['grant_reason' => null])->assertSessionHasErrors('grant_reason');
        $this->save($user, ['auditor', 'pegawai'])->assertSessionHasErrors('roles');
        $this->save($user, ['bendahara', 'kepala_bagian'])->assertSessionHasErrors('roles');

        $until = now()->addDays(10)->toDateString();
        $this->save($user, ['pegawai', 'kasubbag'], ['valid_until' => [$this->role('kasubbag')->id => $until]])->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->hasRole('kasubbag'));
        $this->save($user, ['pegawai', 'kasubbag'], ['valid_until' => [$this->role('kasubbag')->id => $until], 'grant_reason' => null])->assertSessionHasNoErrors();
        $this->get(route('super-admin.users.edit', $user))->assertOk()->assertSee('SK 12/2026');
        $this->travel(11)->days();
        $this->assertSame(['pegawai'], $user->fresh()->activeRoleCodes()->all());
    }

    public function test_role_page_shows_real_access_and_protects_roles_in_use(): void
    {
        $this->assertSame(['Keuangan'], RoleCatalog::modules()['bendahara']);
        $this->assertContains('Inbox Persetujuan', RoleCatalog::modules()['kasubbag']);

        $holder = $this->userWithRole('bendahara');
        $role = $this->role('bendahara');
        $this->get(route('super-admin.roles.index'))->assertOk()->assertSee('Keuangan');
        $this->get(route('super-admin.roles.edit', $role))->assertOk()->assertSee($holder->name);
        $this->put(route('super-admin.roles.update', $this->role('super_admin')), ['name' => 'SA', 'description' => 'x', 'is_active' => 0])->assertSessionHas('error');
        $this->put(route('super-admin.roles.update', $role), ['name' => 'Bendahara', 'description' => 'Membayar', 'is_active' => 0])->assertSessionHas('success');
        $this->assertFalse($holder->fresh()->hasActiveRole());

        $this->delete(route('super-admin.roles.destroy', $role))->assertSessionHas('error');
        $this->delete(route('super-admin.roles.destroy', $this->role('coba')))->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['code' => 'coba']);
    }

    public function test_audit_log_can_be_filtered_and_exported_but_not_changed(): void
    {
        $user = $this->userWithRole('pegawai');
        $this->save($user, ['kasubbag'])->assertSessionHasNoErrors();
        ActivityLog::create(['action' => 'vehicle.created', 'description' => '=cmd()', 'created_at' => now()->subDays(5)]);

        $url = fn (array $filter) => route('super-admin.activity-log.index', $filter);
        $this->get($url(['module' => 'Administrasi']))->assertOk()->assertSee('Mengubah role')->assertSee('pegawai')->assertDontSee('=cmd()');
        $this->get($url(['to' => now()->subDays(2)->toDateString()]))->assertSee('=cmd()')->assertDontSee('Mengubah role');
        $this->get($url(['q' => $this->admin->email]))->assertSee('Mengubah role');

        $csv = $this->get(route('super-admin.activity-log.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=cmd()", $csv);
        $this->assertDatabaseHas('activity_logs', ['action' => 'log.exported', 'actor_user_id' => $this->admin->id]);

        $log = ActivityLog::firstWhere('action', 'user.roles-updated');
        $log->update(['description' => 'diubah']);
        $log->delete();
        $this->assertStringContainsString('SK 12/2026', $log->fresh()->description);

        $this->actingAs($user)->get($url([]))->assertForbidden();
    }
}
