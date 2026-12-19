<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BlockedIp;
use App\Models\Role;
use App\Models\SecurityThreat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function userWithRole(string $code): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['code' => $code], ['name' => 'Role '.$code, 'is_active' => true])->id, ['valid_from' => now()->subDay()]);

        return $user;
    }

    private function threat(string $type): ?SecurityThreat
    {
        return SecurityThreat::firstWhere('type', $type);
    }

    public function test_attack_patterns_are_recorded_once_without_secrets(): void
    {
        $this->get('/login?q='.urlencode("' OR 1=1 --"));
        $this->get('/login?q='.urlencode('<script>alert(1)</script>'));
        $this->assertSame(1, SecurityThreat::count());
        $this->assertSame([2, 'high'], [$this->threat('injection')->hits, $this->threat('injection')->severity]);

        $this->post('/login', ['email' => 'a@example.com', 'password' => "' OR 1=1 <script>"]);
        $this->assertSame(2, $this->threat('injection')->hits);

        $this->get('/.env')->assertNotFound();
        $this->get('/wp-login.php')->assertNotFound();
        $this->assertSame(2, $this->threat('scanning')->hits);
    }

    public function test_ordinary_office_text_is_not_flagged(): void
    {
        foreach (["Undangan rapat Jum'at dan 'Evaluasi' = penting", 'Pilih dari daftar; hapus yang lama', 'Select union pegawai', 'https://example.com/a/../b', 'Kontrak A | B dan C; cat tembok 5 kaleng'] as $text) {
            $this->get('/login?q='.urlencode($text));
        }
        $this->get('/halaman-salah')->assertNotFound();
        $this->assertSame(0, SecurityThreat::count());

        $this->get('/login?q='.urlencode('x; cat /var/log/syslog'));
        $this->assertSame(1, SecurityThreat::count());
    }

    public function test_login_attacks_are_detected(): void
    {
        $user = $this->userWithRole('pegawai');
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }
        $this->assertSame($user->id, $this->threat('brute_force')->user_id);

        $this->travel(6)->minutes();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticated();
        $this->assertSame('high', $this->threat('suspicious_login')->severity);

        $this->get(route('super-admin.security.index'))->assertForbidden();
        $this->assertSame($user->id, $this->threat('access_denied')->user_id);
        $this->post('/logout');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => "akun{$i}@example.com", 'password' => 'salah']);
        }
        $this->assertNotNull($this->threat('password_spraying'));
    }

    public function test_super_admin_login_from_a_new_address_is_flagged(): void
    {
        $admin = $this->userWithRole('super_admin');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password']);
        $this->assertNull($this->threat('new_location'));
        $this->post('/logout');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post('/login', ['email' => $admin->email, 'password' => 'password']);
        $this->assertSame('203.0.113.9', $this->threat('new_location')->ip_address);
    }

    public function test_incident_is_handled_blocked_and_reported(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/login?q='.urlencode('1 UNION SELECT password'));
        $threat = $this->threat('injection');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->actingAs($this->userWithRole('super_admin'));

        $this->get(route('super-admin.security.index'))->assertOk()->assertSee('203.0.113.9');
        $this->get(route('super-admin.security.show', $threat))->assertOk()->assertSee('UNION SELECT');
        $this->get(route('super-admin.security.report', $threat))->assertNotFound();

        $update = route('super-admin.security.update', $threat);
        $this->put($update, ['status' => 'incident', 'handling_note' => 'Dicek'])->assertSessionHasErrors('impact');
        $this->put($update, ['status' => 'incident', 'handling_note' => 'Dicek', 'impact' => 'Tidak ada data bocor'])->assertSessionHasNoErrors();
        $this->get(route('super-admin.security.report', $threat))->assertOk()->assertSee('Tidak ada data bocor');
        $this->put($update, ['status' => 'handled', 'handling_note' => 'Diblokir', 'impact' => 'Tidak ada data bocor'])->assertSessionHas('success');
        $this->put($update, ['status' => 'false_alarm', 'handling_note' => 'x'])->assertSessionHas('error');
        $this->assertTrue(ActivityLog::where('action', 'security.handled')->exists());

        $block = route('super-admin.security.block');
        $this->post($block, ['ip_address' => '127.0.0.1', 'reason' => 'x', 'hours' => 1])->assertSessionHas('error');
        $this->post($block, ['ip_address' => '203.0.113.9', 'reason' => 'Injeksi', 'hours' => 1])->assertSessionHas('success');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/login')->assertForbidden();
        $this->travel(61)->minutes();
        $this->get('/login')->assertRedirect();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->delete(route('super-admin.security.unblock', BlockedIp::firstOrFail()))->assertSessionHas('success');
        $this->assertSame(0, BlockedIp::count());
    }
}
