# 01 Akun dan keamanan

Siapa boleh masuk, apa yang boleh dibuka, dan bagaimana semuanya dicatat.

## Letak

| | |
|---|---|
| Menu | Administrasi: **Kelola User**, **Kelola Role**, **Audit Log**, **Keamanan Siber**. Menu akun: **Profil Saya**, **Ganti Password** |
| Yang bisa membuka | Super Admin untuk menu Administrasi. Semua orang untuk profil dan password sendiri |
| Route | [`routes/auth.php`](../../routes/auth.php), [`routes/super-admin.php`](../../routes/super-admin.php), [`routes/shared.php`](../../routes/shared.php) |
| Controller | [`app/Http/Controllers/SuperAdmin/UserController.php`](../../app/Http/Controllers/SuperAdmin/UserController.php), [`app/Http/Controllers/SuperAdmin/RoleController.php`](../../app/Http/Controllers/SuperAdmin/RoleController.php), [`app/Http/Controllers/SuperAdmin/SecurityController.php`](../../app/Http/Controllers/SuperAdmin/SecurityController.php), [`app/Http/Controllers/SuperAdmin/ActivityLogController.php`](../../app/Http/Controllers/SuperAdmin/ActivityLogController.php) |
| Aturan | [`app/Support/PasswordPolicy.php`](../../app/Support/PasswordPolicy.php), [`app/Support/RoleCatalog.php`](../../app/Support/RoleCatalog.php), [`app/Support/ThreatDetector.php`](../../app/Support/ThreatDetector.php) |
| Tabel | `users`, `roles`, `user_roles`, `activity_logs`, `security_threats`, `blocked_ips` |

## Alur masuk

![Yang terjadi saat tombol Masuk ditekan](../gambar/akun-login.png)

*Gambar: Yang terjadi saat tombol Masuk ditekan.*

| Langkah | Fungsi | Yang berubah |
|---|---|---|
| Tombol **Masuk** | [`AuthenticatedSessionController::store()`](../../app/Http/Controllers/Auth/AuthenticatedSessionController.php#L25) memanggil [`LoginRequest::authenticate()`](../../app/Http/Requests/Auth/LoginRequest.php#L49) | Hitungan gagal di `cache` |
| Berhasil atau gagal | [`AuthEventLogger::register()`](../../app/Support/AuthEventLogger.php#L16) mendengarkan kejadian login | `activity_logs` bertambah, `users.last_login_at` diisi |
| Cek pola mencurigakan | [`ThreatDetector::loginSucceeded()`](../../app/Support/ThreatDetector.php#L66), [`ThreatDetector::loginFailed()`](../../app/Support/ThreatDetector.php#L50) | `security_threats` bila cocok |
| Pindah halaman | [`EnsureAccountIsUsable::handle()`](../../app/Http/Middleware/EnsureAccountIsUsable.php#L13) | Diarahkan ke ganti password atau profil |
| **Simpan Password** | [`PasswordController::update()`](../../app/Http/Controllers/Auth/PasswordController.php#L25) | `password`, `must_change_password`, `password_changed_at` |
| **Simpan dan Mulai** | [`ProfileController::update()`](../../app/Http/Controllers/Shared/ProfileController.php#L23) | Biodata, `must_complete_profile` jadi 0 |

Dua hitungan gagal dipisah dengan sengaja. Yang per akun menahan tebakan ke satu orang. Yang per IP menahan satu komputer yang mencoba banyak akun.

Dari [`EnsureAccountIsUsable::handle()`](../../app/Http/Middleware/EnsureAccountIsUsable.php#L13):

```php
public function handle(Request $request, Closure $next): Response
{
    $user = $request->user();
    if ($user?->deactivated_at) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => 'Akun ini sudah dinonaktifkan. Hubungi Super Admin.']);
    }
    if ($user?->needsNewPassword() && ! $request->routeIs('password.edit', 'password.update', 'logout')) {
        abort_if($request->expectsJson(), 403, 'Ganti password dulu.');

        return redirect()->route('password.edit')->with('error', $user->must_change_password ? 'Ganti password sementara dulu sebelum memakai aplikasi.' : 'Masa berlaku password sudah habis. Buat password baru.');
    }

    if ($user?->must_complete_profile && ! $request->routeIs('profile.*', 'password.edit', 'password.update', 'translate.batch', 'logout')) {
        abort_if($request->expectsJson(), 403, 'Lengkapi profil dulu.');

        return redirect()->route('profile.edit');
    }

    return $next($request);
}
```

Penjelasannya:

- Akun nonaktif langsung dikeluarkan pada klik berikutnya, tidak menunggu sesinya habis.
- `routeIs(...)` mengecualikan halaman ganti password, profil, dan keluar. Tanpa itu pengguna akan diarahkan berputar-putar.
- Urutannya tetap: password dulu, baru profil.

## Membuat akun

Tidak ada pendaftaran mandiri. Satu-satunya jalan adalah **Kelola User**, tombol **Akun Baru**.

![Siklus hidup akun](../gambar/akun-siklus.png)

*Gambar: Siklus hidup akun.*

Dari [`UserController::store()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L42):

```php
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
```

- `PasswordPolicy::temporary()` membuat password acak tanpa huruf yang mirip, misalnya O dan I, supaya mudah dibacakan.
- Password itu ditampilkan sekali lewat [`UserController::showPassword()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L157) dan tidak ditulis ke log.
- `changeRoles()` menyimpan siapa pemberi role dan dasarnya.

Akun tidak pernah dihapus. Surat, persetujuan, dan pembayaran menunjuk ke akun itu, jadi menghapusnya merusak riwayat. Gantinya [`UserController::deactivate()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L115).

## Role

Role tersimpan di `roles`, pemberiannya di `user_roles`. Satu akun bisa punya beberapa role, masing-masing dengan tanggal berakhir. [`User::hasRole()`](../../app/Models/User.php#L137) hanya menghitung role yang aktif, sudah berlaku, dan belum habis.

Dari [`User::currentlyValid()`](../../app/Models/User.php#L130):

```php
private static function currentlyValid($query)
{
    return $query->where('roles.is_active', true)
        ->where('user_roles.valid_from', '<=', now())
        ->where(fn ($q) => $q->whereNull('user_roles.valid_until')->orWhere('user_roles.valid_until', '>=', now()));
}
```

Kombinasi yang dilarang diperiksa oleh fungsi ini:

Dari [`RoleCatalog::conflict()`](../../app/Support/RoleCatalog.php#L65):

```php
/**
 * Role yang tidak boleh dipegang satu orang: pemeriksa harus bebas dari pekerjaan yang diperiksa,
 * dan yang menyetujui uang tidak boleh sekaligus membayarkannya.
 *
 * @param  list<string>  $codes
 */
public static function conflict(array $codes): ?string
{
    if (in_array('auditor', $codes, true) && count($codes) > 1) {
        return 'Auditor tidak boleh merangkap role lain supaya pemeriksaannya independen.';
    }
    if (in_array('bendahara', $codes, true) && array_intersect(['kepala_bagian', 'kasubbag'], $codes)) {
        return 'Bendahara tidak boleh merangkap pejabat yang menyetujui pengajuan.';
    }

    return null;
}
```

Nama dan keterangan role bisa diubah di **Kelola Role**, tetapi kodenya tidak, karena kode itu ditulis langsung di route dan controller.

## Audit log

Perubahan di tiap modul memanggil [`ActivityLogger::log()`](../../app/Support/ActivityLogger.php#L11). Nama aktivitasnya berpola `modul.objek.kejadian`, misalnya `letter.incoming.created`. Kata pertama menentukan kelompok di saringan, kata terakhir menentukan kata kerja yang tampil ([`ActivityLog::MODULES`](../../app/Models/ActivityLog.php#L14), [`ActivityLog::VERBS`](../../app/Models/ActivityLog.php#L20)).

Log tidak bisa diubah atau dihapus lewat modelnya:

Dari [`ActivityLog::booted()`](../../app/Models/ActivityLog.php#L36):

```php
protected static function booted(): void
{
    static::updating(fn () => false);
    static::deleting(fn () => false);
}
```

## Keamanan siber

Setelah setiap halaman selesai, [`DetectThreats::handle()`](../../app/Http/Middleware/DetectThreats.php#L13) memanggil [`ThreatDetector::inspect()`](../../app/Support/ThreatDetector.php#L34). Yang dikenali (daftar lengkap di [`SecurityThreat::TYPES`](../../app/Models/SecurityThreat.php#L13)):

| Jenis | Tanda | Tingkat |
|---|---|---|
| Percobaan injeksi | Isian berpola SQL, skrip, atau perintah sistem | Tinggi |
| Tebak password ke banyak akun | 5 akun gagal dari satu IP dalam 10 menit | Tinggi |
| Berhasil masuk setelah banyak gagal | 5 kali gagal dalam 30 menit lalu berhasil | Tinggi |
| Tebak password satu akun | Login terkunci | Sedang |
| Pemindaian celah | Mencari `.env`, `wp-admin`, atau 30 halaman tidak ada dalam semenit | Sedang |
| Membuka halaman tanpa hak | Jawaban 403 untuk akun yang sedang masuk | Rendah |
| Masuk dari alamat baru | Super Admin masuk dari IP yang belum pernah dipakai | Rendah |

Dari [`ThreatDetector::record()`](../../app/Support/ThreatDetector.php#L81):

```php
public static function record(string $type, Request $request, ?User $user = null, ?string $evidence = null): void
{
    rescue(function () use ($type, $request, $user, $evidence) {
        $threat = SecurityThreat::unresolved()->where('type', $type)->where('ip_address', $request->ip())->where('user_id', $user?->id)->where('last_seen_at', '>=', now()->subDay())->first();
        $details = ['target' => Str::limit($request->method().' /'.ltrim($request->path(), '/'), 290), 'evidence' => $evidence ? Str::limit($evidence, 290) : null, 'user_agent' => Str::limit((string) $request->userAgent(), 290), 'last_seen_at' => now()];
        $severity = SecurityThreat::TYPES[$type][1];
        if (! $threat) {
            SecurityThreat::create($details + ['type' => $type, 'severity' => $severity, 'ip_address' => $request->ip(), 'user_id' => $user?->id, 'first_seen_at' => now()]);

            return;
        }
        $hits = $threat->hits + 1;
        // Kejadian yang terus berulang naik satu tingkat.
        $threat->update($details + ['hits' => $hits, 'severity' => $hits >= 10 ? ['low' => 'medium', 'medium' => 'high', 'high' => 'high'][$severity] : $severity]);
    });
}
```

- Kejadian yang sama dalam 24 jam tidak menambah baris, hanya menambah `hits`. Ini mencegah tabel membengkak.
- Mulai 10 kali berulang, tingkatnya naik satu.
- `rescue(...)` berarti kegagalan mencatat tidak mengganggu pengguna.
- Isi password tidak ikut diperiksa dan dicatat, lihat [`ThreatDetector::SECRET_FIELDS`](../../app/Support/ThreatDetector.php#L27).

Penanganannya di [`SecurityController::update()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L41): insiden ditangani, selesai, atau bukan ancaman. Alamat IP diblokir lewat [`SecurityController::block()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L66).

**Yang perlu diketahui:** bila pengguna memilih bahasa selain Indonesia, teks halaman dikirim ke Google Translate oleh [`TranslateController::batch()`](../../app/Http/Controllers/TranslateController.php#L10). Untuk halaman berisi data rahasia, pakai bahasa Indonesia.

## Kapan ditolak

| Aturan | Letak |
|---|---|
| Password minimal 10 karakter, huruf besar, kecil, angka | [`PasswordPolicy::rule()`](../../app/Support/PasswordPolicy.php#L31) |
| Password lebih dari 180 hari harus diganti | [`User::needsNewPassword()`](../../app/Models/User.php#L74), [`config/auth.php`](../../config/auth.php) |
| Super Admin tidak bisa mencabut rolenya sendiri | [`UserController::update()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L68) |
| Super Admin tidak bisa menonaktifkan dirinya sendiri | [`UserController::deactivate()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L115) |
| Perubahan role wajib punya dasar | [`UserController::checkRoles()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L189) |
| Mengubah akun atau role harus mengetik password lagi | `password.confirm` di [`routes/super-admin.php`](../../routes/super-admin.php) |

## Daftar alamat

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Menampilkan daftar | `GET` `/admin/activity-log` | [`ActivityLogController::index()`](../../app/Http/Controllers/SuperAdmin/ActivityLogController.php#L15) | [`super-admin.activity-log.index`](../../resources/views/super-admin/activity-log/index.blade.php) |
| Mengunduh log sebagai CSV | `GET` `/admin/activity-log/export` | [`ActivityLogController::export()`](../../app/Http/Controllers/SuperAdmin/ActivityLogController.php#L26) | unduhan berkas |
| Menampilkan daftar | `GET` `/admin/roles` | [`RoleController::index()`](../../app/Http/Controllers/SuperAdmin/RoleController.php#L18) | [`super-admin.roles.index`](../../resources/views/super-admin/roles/index.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/roles/{role}` | [`RoleController::update()`](../../app/Http/Controllers/SuperAdmin/RoleController.php#L43) | kembali ke halaman sebelumnya atau daftar |
| Menghapus | `DELETE` `/admin/roles/{role}` | [`RoleController::destroy()`](../../app/Http/Controllers/SuperAdmin/RoleController.php#L58) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/admin/roles/{role}/edit` | [`RoleController::edit()`](../../app/Http/Controllers/SuperAdmin/RoleController.php#L32) | [`super-admin.roles.edit`](../../resources/views/super-admin/roles/edit.blade.php) |
| Menampilkan daftar | `GET` `/admin/security` | [`SecurityController::index()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L18) | [`super-admin.security.index`](../../resources/views/super-admin/security/index.blade.php) |
| Memblokir alamat IP | `POST` `/admin/security/blocked-ips` | [`SecurityController::block()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L66) | kembali ke halaman sebelumnya atau daftar |
| Membuka blokir alamat IP | `DELETE` `/admin/security/blocked-ips/{blockedIp}` | [`SecurityController::unblock()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L78) | kembali ke halaman sebelumnya atau daftar |
| Membuka detail | `GET` `/admin/security/{threat}` | [`SecurityController::show()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L32) | [`super-admin.security.show`](../../resources/views/super-admin/security/show.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/security/{threat}` | [`SecurityController::update()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L41) | kembali ke halaman sebelumnya atau daftar |
| Laporan insiden siap cetak | `GET` `/admin/security/{threat}/report` | [`SecurityController::report()`](../../app/Http/Controllers/SuperAdmin/SecurityController.php#L59) | [`super-admin.security.report`](../../resources/views/super-admin/security/report.blade.php) |
| Menampilkan daftar | `GET` `/admin/users` | [`UserController::index()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L21) | [`super-admin.users.index`](../../resources/views/super-admin/users/index.blade.php) |
| Menyimpan data baru | `POST` `/admin/users` | [`UserController::store()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L42) | kembali ke halaman sebelumnya atau daftar |
| Membuka form tambah | `GET` `/admin/users/create` | [`UserController::create()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L37) | [`super-admin.users.form`](../../resources/views/super-admin/users/form.blade.php) |
| Menyimpan perubahan | `PUT` `/admin/users/{user}` | [`UserController::update()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L68) | kembali ke halaman sebelumnya atau daftar |
| Mengaktifkan akun lagi | `POST` `/admin/users/{user}/activate` | [`UserController::activate()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L134) | kembali ke halaman sebelumnya atau daftar |
| Menonaktifkan akun dan mencabut role | `POST` `/admin/users/{user}/deactivate` | [`UserController::deactivate()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L115) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ubah | `GET` `/admin/users/{user}/edit` | [`UserController::edit()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L63) | [`super-admin.users.form`](../../resources/views/super-admin/users/form.blade.php) |
| Membuat password sementara baru | `POST` `/admin/users/{user}/reset-password` | [`UserController::resetPassword()`](../../app/Http/Controllers/SuperAdmin/UserController.php#L99) | kembali ke halaman sebelumnya atau daftar |

| Yang terjadi | Alamat | Fungsi | Halaman yang dibuka |
|---|---|---|---|
| Meminta password lagi sebelum aksi penting | `GET` `/confirm-password` | [`ConfirmablePasswordController::show()`](../../app/Http/Controllers/Auth/ConfirmablePasswordController.php#L17) | [`auth.confirm-password`](../../resources/views/auth/confirm-password.blade.php) |
| Membuka form lupa password | `GET` `/forgot-password` | [`PasswordResetLinkController::create()`](../../app/Http/Controllers/Auth/PasswordResetLinkController.php#L17) | [`auth.forgot-password`](../../resources/views/auth/forgot-password.blade.php) |
| Mengirim tautan reset password | `POST` `/forgot-password` | [`PasswordResetLinkController::store()`](../../app/Http/Controllers/Auth/PasswordResetLinkController.php#L27) | kembali ke halaman sebelumnya atau daftar |
| Membuka halaman login atau memproses login | `GET` `/login` | [`AuthenticatedSessionController::create()`](../../app/Http/Controllers/Auth/AuthenticatedSessionController.php#L17) | [`auth.login`](../../resources/views/auth/login.blade.php) |
| Keluar dari aplikasi | `POST` `/logout` | [`AuthenticatedSessionController::destroy()`](../../app/Http/Controllers/Auth/AuthenticatedSessionController.php#L37) | kembali ke halaman sebelumnya atau daftar |
| Membuka form ganti password | `GET` `/password` | [`PasswordController::edit()`](../../app/Http/Controllers/Auth/PasswordController.php#L17) | [`auth.change-password`](../../resources/views/auth/change-password.blade.php) |
| Menyimpan password baru | `PUT` `/password` | [`PasswordController::update()`](../../app/Http/Controllers/Auth/PasswordController.php#L25) | kembali ke halaman sebelumnya atau daftar |
| Membuka profil sendiri | `GET` `/profile` | [`ProfileController::edit()`](../../app/Http/Controllers/Shared/ProfileController.php#L18) | [`profile.edit`](../../resources/views/profile/edit.blade.php) |
| Menyimpan profil | `PUT` `/profile` | [`ProfileController::update()`](../../app/Http/Controllers/Shared/ProfileController.php#L23) | kembali ke halaman sebelumnya atau daftar |
| Menampilkan foto profil | `GET` `/profile/photo/{user}` | [`ProfileController::photo()`](../../app/Http/Controllers/Shared/ProfileController.php#L46) | kembali ke halaman sebelumnya atau daftar |
| Menyimpan password baru dari email | `POST` `/reset-password` | [`NewPasswordController::store()`](../../app/Http/Controllers/Auth/NewPasswordController.php#L33) | kembali ke halaman sebelumnya atau daftar |
| Membuka form password baru dari email | `GET` `/reset-password/{token}` | [`NewPasswordController::create()`](../../app/Http/Controllers/Auth/NewPasswordController.php#L23) | [`auth.reset-password`](../../resources/views/auth/reset-password.blade.php) |
| Pencarian data di bar atas | `GET` `/search` | [`SearchController::__invoke()`](../../app/Http/Controllers/Shared/SearchController.php#L13) | kembali ke halaman sebelumnya atau daftar |
| Menerjemahkan teks halaman | `POST` `/translate-batch` | [`TranslateController::batch()`](../../app/Http/Controllers/TranslateController.php#L10) | kembali ke halaman sebelumnya atau daftar |

Form masuk dan form konfirmasi password dikirim (`POST`) ke alamat yang sama dengan halamannya: [`AuthenticatedSessionController::store()`](../../app/Http/Controllers/Auth/AuthenticatedSessionController.php#L25) dan [`ConfirmablePasswordController::store()`](../../app/Http/Controllers/Auth/ConfirmablePasswordController.php#L25).

## Cara menguji

[`tests/Feature/AdministrationTest.php`](../../tests/Feature/AdministrationTest.php), [`tests/Feature/SecurityMonitoringTest.php`](../../tests/Feature/SecurityMonitoringTest.php), [`tests/Feature/ProfileTest.php`](../../tests/Feature/ProfileTest.php), dan folder `tests/Feature/Auth`.
