<?php

use App\Models\Admin;
use App\Models\BasisPengetahuanTA;
use App\Models\Bimbingan;
use App\Models\DeviceToken;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\RisikoKonfigurasi;
use App\Models\User;
use Database\Seeders\RisikoKonfigurasiSeeder;
use Illuminate\Support\Facades\Hash;

function adminWebSession(Admin $admin): array
{
    return [
        'admin_user' => [
            'user_id'  => $admin->user_id,
            'nama'     => $admin->user->nama,
            'email'    => $admin->user->email,
            'role'     => 'admin',
            'admin_id' => $admin->admin_id,
            'jabatan'  => $admin->jabatan,
        ],
    ];
}

// =========================================================================
// T-116: Admin Session Fixation, DB Auth Re-Validation & Token Revocation
// =========================================================================

it('regenerates session ID on admin web login and invalidates on logout (T-116)', function () {
    $this->withoutVite();

    $user = User::factory()->admin()->create([
        'email'         => 'admin.t116@example.com',
        'password_hash' => Hash::make('password123'),
        'status_akun'   => 'aktif',
    ]);
    Admin::factory()->forUser($user)->create();

    $this->get('/admin/login')->assertOk();
    $preLoginSessionId = session()->getId();

    $loginRes = $this->post('/admin/login', [
        'email'    => 'admin.t116@example.com',
        'password' => 'password123',
    ]);

    $loginRes->assertRedirect('/admin/dashboard');
    expect(session()->getId())->not->toBe($preLoginSessionId)
        ->and(session('admin_user.user_id'))->toBe($user->user_id);

    $logoutRes = $this->post('/admin/logout');
    $logoutRes->assertRedirect('/admin/login');
    expect(session()->has('admin_user'))->toBeFalse();
});

it('rejects admin login safely when user lacks admin profile record (T-116)', function () {
    User::factory()->admin()->create([
        'email'         => 'orphan.admin@example.com',
        'password_hash' => Hash::make('password123'),
        'status_akun'   => 'aktif',
    ]);

    $res = $this->from('/admin/login')->post('/admin/login', [
        'email'    => 'orphan.admin@example.com',
        'password' => 'password123',
    ]);

    $res->assertRedirect('/admin/login')
        ->assertSessionHasErrors('email');
    expect(session()->has('admin_user'))->toBeFalse();
});

it('blocks deactivated or demoted admins in AdminAuthMiddleware against live DB state (T-116)', function () {
    $this->withoutVite();

    $admin = Admin::factory()->create();
    $session = adminWebSession($admin);

    // Active admin can access dashboard
    $this->withSession($session)->get('/admin/dashboard')->assertOk();

    // Deactivate admin in DB
    $admin->user->update(['status_akun' => 'nonaktif']);

    $this->withSession($session)
        ->get('/admin/dashboard')
        ->assertRedirect('/admin/login');
    expect(session()->has('admin_user'))->toBeFalse();

    // Re-activate user but demote role
    $admin->user->update(['status_akun' => 'aktif', 'role' => 'dosen']);

    $this->withSession($session)
        ->get('/admin/dashboard')
        ->assertRedirect('/admin/login');
});

it('revokes Sanctum tokens and deactivates FCM device tokens when Admin deactivates a user via Web or API (T-116)', function () {
    $admin = Admin::factory()->create();
    $dosen = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();

    $dosenToken = apiToken($dosen->user);
    $mhsToken = apiToken($mahasiswa->user);

    DeviceToken::create([
        'user_id'   => $dosen->user_id,
        'token'     => 'fcm-dosen-t116',
        'platform'  => 'android',
        'is_active' => true,
    ]);
    DeviceToken::create([
        'user_id'   => $mahasiswa->user_id,
        'token'     => 'fcm-mhs-t116',
        'platform'  => 'ios',
        'is_active' => true,
    ]);

    // Deactivate Dosen via Admin API
    $this->withHeaders(authHeaders($admin->user))
        ->putJson("/api/v1/admin/dosen/{$dosen->dosen_id}", [
            'status_akun' => 'nonaktif',
        ])
        ->assertOk()
        ->assertJsonPath('data.user.status_akun', 'nonaktif');

    expect($dosen->user->tokens()->count())->toBe(0)
        ->and(DeviceToken::where('user_id', $dosen->user_id)->where('is_active', true)->count())->toBe(0);

    // Old Bearer token can no longer reach auth:sanctum endpoints
    auth()->forgetGuards();
    $this->withHeaders(['Authorization' => 'Bearer ' . $dosenToken, 'Accept' => 'application/json'])
        ->getJson('/api/v1/profile')
        ->assertUnauthorized();

    // Deactivate Mahasiswa via Admin Web
    $this->flushHeaders();
    $this->withSession(adminWebSession($admin))
        ->put("/admin/mahasiswa/{$mahasiswa->mahasiswa_id}", [
            'nama'        => $mahasiswa->user->nama,
            'email'       => $mahasiswa->user->email,
            'nim'         => $mahasiswa->nim,
            'prodi'       => $mahasiswa->prodi,
            'angkatan'    => $mahasiswa->angkatan,
            'status_akun' => 'nonaktif',
        ])
        ->assertRedirect('/admin/mahasiswa');

    expect($mahasiswa->user->tokens()->count())->toBe(0)
        ->and(DeviceToken::where('user_id', $mahasiswa->user_id)->where('is_active', true)->count())->toBe(0);

    auth()->forgetGuards();
    $this->withHeaders(['Authorization' => 'Bearer ' . $mhsToken, 'Accept' => 'application/json'])
        ->getJson('/api/v1/profile')
        ->assertUnauthorized();
});

// =========================================================================
// T-117: Exception Sanitization, status_akun Validation & Dead Controllers
// =========================================================================

it('removes dead legacy Admin API controllers and validates status_akun + unique email on update (T-117)', function () {
    expect(file_exists(app_path('Http/Controllers/Api/Admin/DosenController.php')))->toBeFalse()
        ->and(file_exists(app_path('Http/Controllers/Api/Admin/MahasiswaController.php')))->toBeFalse();

    $admin = Admin::factory()->create();
    $dosen = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();

    // Invalid status_akun returns 422 validation error instead of DB 500
    $this->withHeaders(authHeaders($admin->user))
        ->putJson("/api/v1/admin/dosen/{$dosen->dosen_id}", [
            'status_akun' => 'suspended',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['status_akun']);

    $this->withHeaders(authHeaders($admin->user))
        ->putJson("/api/v1/admin/mahasiswa/{$mahasiswa->mahasiswa_id}", [
            'status_akun' => 'invalid_status',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['status_akun']);

    // Keeping own email on update succeeds (Rule::unique ignore check)
    $this->withHeaders(authHeaders($admin->user))
        ->putJson("/api/v1/admin/dosen/{$dosen->dosen_id}", [
            'nama'  => 'Dosen Updated Name',
            'email' => $dosen->user->email,
        ])
        ->assertOk()
        ->assertJsonPath('data.user.nama', 'Dosen Updated Name');

    $this->withHeaders(authHeaders($admin->user))
        ->putJson("/api/v1/admin/mahasiswa/{$mahasiswa->mahasiswa_id}", [
            'nama'  => 'Mahasiswa Updated Name',
            'email' => $mahasiswa->user->email,
        ])
        ->assertOk()
        ->assertJsonPath('data.user.nama', 'Mahasiswa Updated Name');
});

it('does not leak raw exception messages from Admin CRUD controllers on unexpected failures (T-117)', function () {
    $admin = Admin::factory()->create();
    $adminHeaders = authHeaders($admin->user);
    $session = adminWebSession($admin);

    User::creating(function () {
        throw new \RuntimeException('SQLSTATE[42S02]: secret_internal_table_leak');
    });

    $apiRes = $this->withHeaders($adminHeaders)
        ->postJson('/api/v1/admin/dosen', [
            'nama'            => 'Test Dosen',
            'email'           => 'test.leak.dosen@example.com',
            'password'        => 'password123',
            'nid'             => '99990001',
            'kuota_bimbingan' => 5,
        ]);

    $apiRes->assertStatus(500);
    expect($apiRes->json('message'))
        ->not->toContain('SQLSTATE')
        ->not->toContain('secret_internal_table_leak');

    $webRes = $this->flushHeaders()
        ->withSession($session)
        ->from('/admin/mahasiswa')
        ->post('/admin/mahasiswa', [
            'nama'     => 'Test Mahasiswa',
            'email'    => 'test.leak.mhs@example.com',
            'password' => 'password123',
            'nim'      => '99990002',
            'prodi'    => 'Informatika',
            'angkatan' => 2023,
        ]);

    $webRes->assertRedirect('/admin/mahasiswa');
    expect(session('error'))
        ->not->toContain('SQLSTATE')
        ->not->toContain('secret_internal_table_leak');
});

// =========================================================================
// T-118: Dosen Quota Invariant & Transactional Locking on Quota/Delete
// =========================================================================

it('enforces kuota_bimbingan >= bimbinganAktif in update(), updateKuota(), and guards destroy() (T-118)', function () {
    $admin = Admin::factory()->create();
    $dosen = Dosen::factory()->create(['kuota_bimbingan' => 5]);
    $mhs1 = Mahasiswa::factory()->create();
    $mhs2 = Mahasiswa::factory()->create();

    Bimbingan::factory()->untuk($mhs1, $dosen)->create(['status_bimbingan' => 'aktif']);
    Bimbingan::factory()->untuk($mhs2, $dosen)->create(['status_bimbingan' => 'aktif']);

    // API update() cannot lower quota below 2
    $this->withHeaders(authHeaders($admin->user))
        ->putJson("/api/v1/admin/dosen/{$dosen->dosen_id}", [
            'kuota_bimbingan' => 1,
        ])
        ->assertStatus(422);

    expect($dosen->fresh()->kuota_bimbingan)->toBe(5);

    // Web update() cannot lower quota below 2
    $this->flushHeaders()
        ->withSession(adminWebSession($admin))
        ->from("/admin/dosen/{$dosen->dosen_id}/edit")
        ->put("/admin/dosen/{$dosen->dosen_id}", [
            'nama'            => $dosen->user->nama,
            'email'           => $dosen->user->email,
            'nid'             => $dosen->nid,
            'kuota_bimbingan' => 1,
            'status_akun'     => 'aktif',
        ])
        ->assertRedirect("/admin/dosen/{$dosen->dosen_id}/edit")
        ->assertSessionHas('error');

    expect($dosen->fresh()->kuota_bimbingan)->toBe(5);

    // SupervisorQuotaController::updateKuota() rejects 1 and accepts 2
    $this->withSession(adminWebSession($admin))
        ->from('/admin/supervisor-quota')
        ->put("/admin/supervisor-quota/{$dosen->dosen_id}/kuota", [
            'kuota_bimbingan' => 1,
        ])
        ->assertRedirect('/admin/supervisor-quota')
        ->assertSessionHas('error');

    $this->withSession(adminWebSession($admin))
        ->from('/admin/supervisor-quota')
        ->put("/admin/supervisor-quota/{$dosen->dosen_id}/kuota", [
            'kuota_bimbingan' => 2,
        ])
        ->assertRedirect('/admin/supervisor-quota')
        ->assertSessionHas('success');

    expect($dosen->fresh()->kuota_bimbingan)->toBe(2);

    // Destroy blocked while active supervisions exist
    $this->withHeaders(authHeaders($admin->user))
        ->deleteJson("/api/v1/admin/dosen/{$dosen->dosen_id}")
        ->assertStatus(422);

    $this->flushHeaders()
        ->withSession(adminWebSession($admin))
        ->from('/admin/mahasiswa')
        ->delete("/admin/mahasiswa/{$mhs1->mahasiswa_id}")
        ->assertRedirect('/admin/mahasiswa')
        ->assertSessionHas('error');

    expect(Dosen::find($dosen->dosen_id))->not->toBeNull()
        ->and(Mahasiswa::find($mhs1->mahasiswa_id))->not->toBeNull();

    // Once active supervisions are completed, destroy succeeds
    Bimbingan::where('dosen_id', $dosen->dosen_id)->update(['status_bimbingan' => 'selesai']);

    $this->withHeaders(authHeaders($admin->user))
        ->deleteJson("/api/v1/admin/dosen/{$dosen->dosen_id}")
        ->assertOk();

    expect(Dosen::find($dosen->dosen_id))->toBeNull();
});

// =========================================================================
// T-119: Risk ambang_batas Bounds, Alpine XSS Binding & Basis Pengetahuan
// =========================================================================

it('validates ambang_batas schema, types, and monotonicity on RiskConfig Web and API (T-119)', function () {
    $this->seed(RisikoKonfigurasiSeeder::class);
    $admin = Admin::factory()->create();

    $hariSignal = RisikoKonfigurasi::where('nama_sinyal', 'hari_sejak_bimbingan_terakhir')->firstOrFail();
    $anotasiSignal = RisikoKonfigurasi::where('nama_sinyal', 'anotasi_terbuka_lama')->firstOrFail();
    $periodeSignal = RisikoKonfigurasi::where('nama_sinyal', 'waktu_terpakai_periode')->firstOrFail();

    $invalidPayloads = [
        // Zero / negative
        [$hariSignal, ['ambang_batas' => ['perlu_perhatian' => 0, 'berisiko' => 30]]],
        // Non-monotonic (perlu_perhatian >= berisiko)
        [$hariSignal, ['ambang_batas' => ['perlu_perhatian' => 30, 'berisiko' => 30]]],
        // Non-numeric / nested array
        [$hariSignal, ['ambang_batas' => ['perlu_perhatian' => 'abc', 'berisiko' => 30]]],
        [$hariSignal, ['ambang_batas' => ['perlu_perhatian' => [14], 'berisiko' => 30]]],
        // Missing required key / unexpected key
        [$anotasiSignal, ['ambang_batas' => ['perlu_perhatian' => 1, 'berisiko' => 3]]],
        [$hariSignal, ['ambang_batas' => ['perlu_perhatian' => 10, 'berisiko' => 20, 'extra' => 1]]],
        // Ratio out of bounds (0 < perlu_perhatian < berisiko <= 1)
        [$periodeSignal, ['ambang_batas' => ['perlu_perhatian' => 0.9, 'berisiko' => 1.2]]],
        [$periodeSignal, ['ambang_batas' => ['perlu_perhatian' => 1.0, 'berisiko' => 1.0]]],
    ];

    foreach ($invalidPayloads as [$signal, $payload]) {
        $this->withHeaders(authHeaders($admin->user))
            ->putJson("/api/v1/admin/risiko/konfigurasi/{$signal->konfigurasi_id}", $payload)
            ->assertStatus(422);
    }

    // Web route rejects invalid thresholds cleanly with validation errors
    $this->flushHeaders()
        ->withSession(adminWebSession($admin))
        ->from('/admin/risiko/konfigurasi')
        ->put("/admin/risiko/konfigurasi/{$anotasiSignal->konfigurasi_id}", [
            'bobot'        => 0.15,
            'deskripsi'    => $anotasiSignal->deskripsi,
            'ambang_batas' => [
                'ambang_hari'     => 'not-a-number',
                'perlu_perhatian' => 1,
                'berisiko'        => 3,
            ],
            'is_active' => '1',
        ])
        ->assertRedirect('/admin/risiko/konfigurasi')
        ->assertSessionHasErrors();

    // Valid Web string thresholds are normalized to integers
    $this->withSession(adminWebSession($admin))
        ->put("/admin/risiko/konfigurasi/{$anotasiSignal->konfigurasi_id}", [
            'bobot'        => 0.15,
            'deskripsi'    => $anotasiSignal->deskripsi,
            'ambang_batas' => [
                'ambang_hari'     => '10',
                'perlu_perhatian' => '2',
                'berisiko'        => '4',
            ],
            'is_active' => '1',
        ])
        ->assertRedirect('/admin/risiko/konfigurasi')
        ->assertSessionHas('success');

    $anotasiSignal->refresh();
    expect($anotasiSignal->ambang_batas)->toBe([
        'ambang_hari'     => 10,
        'perlu_perhatian' => 2,
        'berisiko'        => 4,
    ]);
});

it('safely encodes Alpine x-data numeric bindings and normalizes BasisPengetahuan flags/tags (T-119)', function () {
    $this->withoutVite();

    $admin = Admin::factory()->create();
    $session = adminWebSession($admin);

    // Simulate failed form submission leaving malicious old() input for Alpine x-data
    $this->withSession(array_merge($session, [
        '_old_input' => [
            'bobot_kemiripan'    => '0.6, alert(1)',
            'bobot_kuota'        => '0.25',
            'bobot_beban'        => '0.15',
            'ambang_skor_rendah' => '0.3',
        ],
    ]))
        ->get('/admin/rekomendasi/konfigurasi')
        ->assertOk()
        ->assertDontSee('alert(1)', false);

    // BasisPengetahuan store normalizes boolean('is_active') and strips empty tags
    $this->withSession($session)
        ->post('/admin/basis-pengetahuan', [
            'kategori'  => 'panduan',
            'judul'     => 'Panduan Bab 1',
            'konten'    => 'Isi panduan bab 1.',
            'tags'      => ' bab1 , , pendahuluan , ',
            'is_active' => '0',
        ])
        ->assertRedirect('/admin/basis-pengetahuan');

    $entry = BasisPengetahuanTA::where('judul', 'Panduan Bab 1')->firstOrFail();
    expect($entry->is_active)->toBeFalse()
        ->and($entry->tags)->toBe(['bab1', 'pendahuluan']);

    // BasisPengetahuan update respects 'is_active' => '1' and trims empty tags
    $this->withSession($session)
        ->put("/admin/basis-pengetahuan/{$entry->id}", [
            'kategori'  => 'panduan',
            'judul'     => 'Panduan Bab 1 Revisi',
            'konten'    => 'Isi revisi.',
            'tags'      => ' , revisi, ',
            'is_active' => '1',
        ])
        ->assertRedirect('/admin/basis-pengetahuan');

    $entry->refresh();
    expect($entry->is_active)->toBeTrue()
        ->and($entry->tags)->toBe(['revisi']);
});
