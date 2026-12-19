<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** @param  array<string, mixed>  $attributes */
    private function userWithRole(string $code, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['code' => $code], ['name' => $code, 'is_active' => true]);
        $user = User::factory()->create($attributes);
        $user->roles()->attach($role->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function profileData(array $changes = []): array
    {
        return $changes + ['photo' => UploadedFile::fake()->image('foto.jpg', 300, 300), 'phone' => '0812-3456-7890', 'gender' => 'female', 'birth_place' => 'Serang', 'birth_date' => '1990-01-31', 'address' => 'Jalan Veteran 1'];
    }

    public function test_new_account_must_complete_its_profile_before_using_the_application(): void
    {
        $user = $this->userWithRole('pegawai', ['must_complete_profile' => true]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('profile.edit'));
        $this->get(route('pegawai.vehicle-requests.index'))->assertRedirect(route('profile.edit'));
        $this->get(route('profile.edit'))->assertOk()->assertSee('Lengkapi Profil');

        $this->put(route('profile.update'), [])->assertSessionHasErrors(['photo', 'phone', 'gender', 'birth_place', 'birth_date', 'address']);
        $this->assertTrue($user->fresh()->must_complete_profile);

        $this->put(route('profile.update'), $this->profileData())->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
        $user->refresh();
        $this->assertSame('081234567890', $user->phone);
        Storage::disk('local')->assertExists($user->photo_path);
        $this->get('/dashboard')->assertOk()->assertSee('Foto '.$user->name);
        $this->assertStringNotContainsString('081234567890', ActivityLog::all()->toJson());
    }

    public function test_existing_account_is_not_forced_to_complete_its_profile(): void
    {
        $this->actingAs($this->userWithRole('pegawai'))->get('/dashboard')->assertOk();
        $this->get(route('profile.edit'))->assertOk()->assertSee('Profil Saya');
    }

    public function test_replacing_the_photo_removes_the_old_one_and_keeps_it_when_left_empty(): void
    {
        $user = $this->userWithRole('pegawai');
        $this->actingAs($user)->put(route('profile.update'), $this->profileData());
        $first = $user->fresh()->photo_path;

        $this->put(route('profile.update'), $this->profileData(['photo' => null, 'bio' => 'Analis']))->assertSessionHasNoErrors();
        $this->assertSame($first, $user->fresh()->photo_path);
        $this->assertSame('Analis', $user->fresh()->bio);

        $this->put(route('profile.update'), $this->profileData(['photo' => UploadedFile::fake()->image('baru.png')]))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($user->fresh()->photo_path);
    }

    public function test_invalid_photo_phone_and_birth_date_are_rejected(): void
    {
        $this->actingAs($this->userWithRole('pegawai'));
        $invalid = [
            'photo' => [UploadedFile::fake()->create('foto.pdf', 10, 'application/pdf'), UploadedFile::fake()->image('besar.jpg')->size(3000)],
            'phone' => ['12345', 'bukan nomor'],
            'birth_date' => [now()->addDay()->toDateString()],
        ];
        foreach ($invalid as $field => $values) {
            foreach ($values as $value) {
                $this->put(route('profile.update'), $this->profileData([$field => $value]))->assertSessionHasErrors($field);
            }
        }
    }

    public function test_official_account_data_cannot_be_changed_from_the_profile(): void
    {
        $user = $this->userWithRole('pegawai', ['name' => 'Sari Utami', 'email' => 'sari@example.com', 'position' => 'Staf']);
        $this->actingAs($user)->put(route('profile.update'), $this->profileData(['name' => 'Orang Lain', 'email' => 'lain@example.com', 'position' => 'Kepala Bagian', 'employee_number' => '199001012015012001']))->assertSessionHasNoErrors();

        $this->assertSame(['name' => 'Sari Utami', 'email' => 'sari@example.com', 'position' => 'Staf', 'employee_number' => null], $user->fresh()->only(['name', 'email', 'position', 'employee_number']));
    }

    public function test_photo_is_only_visible_to_its_owner_and_super_admin(): void
    {
        $user = $this->userWithRole('pegawai');
        $this->actingAs($user)->put(route('profile.update'), $this->profileData());
        $url = $user->fresh()->photoUrl();

        $this->get($url)->assertOk();
        $this->actingAs($this->userWithRole('super_admin'))->get($url)->assertOk();
        $this->withSession(['auth.password_confirmed_at' => time()])->get(route('super-admin.users.edit', $user))->assertOk()->assertSee('081234567890');
        $this->actingAs($this->userWithRole('pegawai'))->get($url)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_report_menu_is_only_shown_to_the_auditor(): void
    {
        $this->actingAs($this->userWithRole('auditor'))->get('/dashboard')->assertOk()->assertSee('Laporan Pemeriksaan');
        $this->get(route('auditor.reports.index'))->assertOk()->assertSee('Persuratan');
        foreach (['super_admin', 'kepala_bagian', 'pegawai', 'pengemudi', 'bendahara', 'admin_kendaraan', 'petugas_arsip', 'pengurus_bmd', 'admin_persuratan', 'admin_inventaris', 'admin_fasilitas', 'admin_protokol', 'admin_perjalanan_dinas'] as $code) {
            $this->actingAs($this->userWithRole($code))->get('/dashboard')->assertOk()->assertDontSee('>Laporan Pemeriksaan<', false);
        }
    }

    public function test_auditor_export_headings_match_their_columns(): void
    {
        $this->actingAs($this->userWithRole('auditor'));
        $headings = fn (string $type) => str_getcsv(strtok($this->get(route('auditor.export', $type))->assertOk()->streamedContent(), "\n"), ',', '"', '\\');
        $this->assertCount(5, $headings('vehicle-requests'));
        $this->assertCount(9, $headings('travel-requests'));
    }
}
