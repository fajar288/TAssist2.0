<?php

use App\Models\Admin;
use App\Models\Bimbingan;
use App\Models\ChatbotPercakapan;
use App\Models\ChatbotPesan;
use App\Models\DokumenTA;
use App\Models\Dosen;
use App\Models\InformasiTA;
use App\Models\JadwalBimbingan;
use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use App\Models\PeriodeLibur;
use App\Models\PermohonanBimbingan;
use App\Models\ProgresTA;
use App\Models\RisikoSnapshot;
use App\Models\User;
use App\Models\VersiDokumen;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

function w12AdminSession(Admin $admin): array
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
// T-95: Admin Web Login Markup, Logout Form & Auth Guard Hardening
// =========================================================================

it('renders valid login markup and supports admin POST logout and missing-admin guard (T-95)', function () {
    $this->withoutVite();

    $loginPage = $this->get('/admin/login');
    $loginPage->assertOk()
        ->assertDontSee('<label for="email" class="block text-sm mb-2 theme-text-muted font-medium"' . "\n", false);

    $user = User::factory()->admin()->create([
        'email'         => 'w12.admin@example.com',
        'password_hash' => Hash::make('secret123'),
        'status_akun'   => 'aktif',
    ]);
    $admin = Admin::factory()->forUser($user)->create(['jabatan' => 'Koordinator TA']);

    $this->post('/admin/login', [
        'email'    => 'w12.admin@example.com',
        'password' => 'secret123',
    ])->assertRedirect('/admin/dashboard');

    $dashboardHtml = $this->get('/admin/dashboard');
    $dashboardHtml->assertOk()
        ->assertSee('action="' . route('admin.logout') . '"', false)
        ->assertSee('Koordinator TA');

    $this->post('/admin/logout')->assertRedirect('/admin/login');
    expect(session()->has('admin_user'))->toBeFalse();

    $this->get('/admin/dashboard')->assertRedirect('/admin/login');
});

// =========================================================================
// T-96: Monitoring Web Views & Removed Dead Routes
// =========================================================================

it('renders all 5 monitoring views and removes dead create/edit/show routes (T-96)', function () {
    $this->withoutVite();

    $admin = Admin::factory()->create();
    $dosen = Dosen::factory()->create();
    $mhs = Mahasiswa::factory()->create();
    $permohonan = PermohonanBimbingan::factory()->forMahasiswa($mhs)->forDosen($dosen)->create(['status' => 'menunggu']);
    $bimbingan = Bimbingan::factory()->untuk($mhs, $dosen)->create(['status_bimbingan' => 'aktif']);
    JadwalBimbingan::factory()->forBimbingan($bimbingan)->create();
    $dokumen = DokumenTA::factory()->forBimbingan($bimbingan)->create();
    VersiDokumen::factory()->create(['dokumen_id' => $dokumen->dokumen_id]);
    ProgresTA::factory()->forBimbingan($bimbingan)->create();

    $session = w12AdminSession($admin);

    $this->withSession($session)->get('/admin/monitoring/permohonan')->assertOk()->assertSee($permohonan->topik_ta);
    $this->withSession($session)->get('/admin/monitoring/bimbingan')->assertOk()->assertSee($mhs->user->nama);
    $this->withSession($session)->get('/admin/monitoring/jadwal')->assertOk()->assertSee($dosen->user->nama);
    $this->withSession($session)->get('/admin/monitoring/dokumen')->assertOk()->assertSee($dokumen->judul_dokumen);
    $this->withSession($session)->get('/admin/monitoring/progres')->assertOk()->assertSee($mhs->user->nama);

    // Dead create/edit/show routes must not resolve to missing-view 500s
    $this->withSession($session)->get('/admin/mahasiswa/create')->assertStatus(405);
    $this->withSession($session)->get("/admin/mahasiswa/{$mhs->mahasiswa_id}/edit")->assertNotFound();
    $this->withSession($session)->get('/admin/dosen/create')->assertStatus(405);
    $this->withSession($session)->get("/admin/dosen/{$dosen->dosen_id}/edit")->assertNotFound();
    $this->withSession($session)->get('/admin/basis-pengetahuan/999')->assertStatus(405);
});

// =========================================================================
// T-97: Manage Profile, Global Search & Real DB Admin Notifications
// =========================================================================

it('wires admin manage profile, global search, and real DB notifications (T-97)', function () {
    $this->withoutVite();

    $user = User::factory()->admin()->create([
        'nama'          => 'Admin Lama',
        'email'         => 'admin.lama@example.com',
        'password_hash' => Hash::make('oldpass123'),
        'status_akun'   => 'aktif',
    ]);
    $admin = Admin::factory()->forUser($user)->create(['jabatan' => 'Staff TA']);
    $session = w12AdminSession($admin);

    // Profile update (including password change)
    $this->withSession($session)->get('/admin/manage-profile')
        ->assertOk()
        ->assertSee('Admin Lama')
        ->assertSee('admin.lama@example.com');

    $this->withSession($session)->put('/admin/manage-profile', [
        'nama'                      => 'Admin Baru',
        'email'                     => 'admin.baru@example.com',
        'jabatan'                   => 'Kepala Prodi',
        'current_password'          => 'oldpass123',
        'new_password'              => 'newpass123',
        'new_password_confirmation' => 'newpass123',
    ])->assertRedirect('/admin/manage-profile')
      ->assertSessionHas('success');

    $user->refresh()->load('admin');
    expect($user->nama)->toBe('Admin Baru')
        ->and($user->email)->toBe('admin.baru@example.com')
        ->and($user->admin->jabatan)->toBe('Kepala Prodi')
        ->and(Hash::check('newpass123', $user->password_hash))->toBeTrue()
        ->and(session('admin_user.nama'))->toBe('Admin Baru');

    // Global Search
    $mhs = Mahasiswa::factory()->create(['nim' => '3312399901', 'prodi' => 'Teknik Informatika']);
    $dosen = Dosen::factory()->create(['nid' => '1988009901', 'bidang_keahlian' => 'AI & Data']);
    InformasiTA::create([
        'admin_id'       => $admin->admin_id,
        'kategori'       => 'pengumuman',
        'judul'          => 'Jadwal Sidang Khusus',
        'konten_or_file' => 'Detail sidang khusus.',
        'published_at'   => null,
    ]);

    $updatedSession = w12AdminSession($admin->fresh(['user']));

    $this->withSession($updatedSession)->get('/admin/search?q=3312399901')
        ->assertOk()
        ->assertSee($mhs->user->nama);

    $this->withSession($updatedSession)->get('/admin/search?q=Jadwal+Sidang+Khusus')
        ->assertOk()
        ->assertSee('Jadwal Sidang Khusus');

    // Real DB Notifications in navbar & mark-read/clear-all
    PermohonanBimbingan::factory()->forMahasiswa($mhs)->forDosen($dosen)->create(['status' => 'menunggu']);

    $dash = $this->withSession($updatedSession)->get('/admin/dashboard');
    $dash->assertOk()
        ->assertSee('Permohonan Menunggu')
        ->assertSee('Draft Informasi TA');

    $this->withSession($updatedSession)->post('/admin/notifications/read-all')->assertRedirect();
    expect(session('admin_read_notifications'))->not->toBeEmpty();

    $this->withSession($updatedSession)->post('/admin/notifications/clear-all')->assertRedirect();
    expect(session('admin_dismissed_notifications'))->not->toBeEmpty();
});

// =========================================================================
// T-98: Scoped orWhere Search Filters, Quota Global Stats & Null/Pct Guards
// =========================================================================

it('scopes orWhere search closures properly and keeps SupervisorQuota global stats intact (T-98)', function () {
    $this->withoutVite();

    $admin = Admin::factory()->create();
    $session = w12AdminSession($admin);
    $headers = authHeaders($admin->user);

    // Mahasiswa: two students in different prodi sharing keyword "9988" in NIM
    $mhsTI = Mahasiswa::factory()->create(['nim' => '3312309988', 'prodi' => 'Teknik Informatika']);
    $mhsSI = Mahasiswa::factory()->create(['nim' => '3312409988', 'prodi' => 'Sistem Informasi']);

    $mhsWeb = $this->withSession($session)->get('/admin/mahasiswa?search=9988&prodi=Teknik+Informatika');
    $mhsWeb->assertOk()->assertSee('3312309988')->assertDontSee('3312409988');

    $mhsApi = $this->withHeaders($headers)->getJson('/api/v1/admin/mahasiswa?search=9988&prodi=Teknik+Informatika');
    $mhsApi->assertOk();
    expect($mhsApi->json('data.data'))->toHaveCount(1)
        ->and($mhsApi->json('data.data.0.nim'))->toBe('3312309988');

    // Dosen: two lecturers sharing keyword "7766" in NID with different bidang_keahlian
    $dsnAI = Dosen::factory()->create(['nid' => '1990007766', 'bidang_keahlian' => 'Kecerdasan Buatan', 'kuota_bimbingan' => 5]);
    $dsnNet = Dosen::factory()->create(['nid' => '1991007766', 'bidang_keahlian' => 'Jaringan Komputer', 'kuota_bimbingan' => 10]);

    $dsnWeb = $this->flushHeaders()->withSession($session)->get('/admin/dosen?search=7766&bidang_keahlian=Kecerdasan+Buatan');
    $dsnWeb->assertOk()->assertSee('1990007766')->assertDontSee('1991007766');

    $dsnApi = $this->withHeaders($headers)->getJson('/api/v1/admin/dosen?search=7766&bidang_keahlian=Kecerdasan+Buatan');
    $dsnApi->assertOk();
    expect($dsnApi->json('data.data'))->toHaveCount(1)
        ->and($dsnApi->json('data.data.0.nid'))->toBe('1990007766');

    // SupervisorQuota: searching for 1 lecturer still reports global totalLecturers (2) & totalSlots (15)
    $quotaView = $this->flushHeaders()->withSession($session)->get('/admin/supervisor-quota?search=Kecerdasan+Buatan');
    $quotaView->assertOk()
        ->assertViewHas('totalLecturers', 2)
        ->assertViewHas('totalSlots', 15);

    // InformasiTA: searching "Panduan" with status=published must NOT leak draft "Panduan Rahasia"
    InformasiTA::create([
        'admin_id'       => $admin->admin_id,
        'kategori'       => 'panduan',
        'judul'          => 'Panduan Publik',
        'konten_or_file' => 'Konten panduan publik.',
        'published_at'   => now()->subDay(),
    ]);
    InformasiTA::create([
        'admin_id'       => $admin->admin_id,
        'kategori'       => 'panduan',
        'judul'          => 'Panduan Draft Rahasia',
        'konten_or_file' => 'Konten draft rahasia.',
        'published_at'   => null,
    ]);

    $infoWeb = $this->withSession($session)->get('/admin/informasi-ta?search=Panduan&status=published');
    $infoWeb->assertOk()
        ->assertSee('data-judul="Panduan Publik"', false)
        ->assertDontSee('data-judul="Panduan Draft Rahasia"', false);

    // Dashboard percentage capped at 100 even if active > quota
    $dsnOver = Dosen::factory()->create(['kuota_bimbingan' => 1]);
    $mhsExtra1 = Mahasiswa::factory()->create();
    $mhsExtra2 = Mahasiswa::factory()->create();
    Bimbingan::factory()->untuk($mhsExtra1, $dsnOver)->create(['status_bimbingan' => 'aktif']);
    Bimbingan::factory()->untuk($mhsExtra2, $dsnOver)->create(['status_bimbingan' => 'aktif']);

    $dashView = $this->withSession($session)->get('/admin/dashboard');
    $dashView->assertOk();
    $quotaRows = collect($dashView->viewData('dosenQuota'));
    expect($quotaRows->every(fn ($row) => $row['pct'] <= 100))->toBeTrue();
});

// =========================================================================
// T-99 & T-100: Validation Parity, Dynamic Prodi & InformasiTA API Sync
// =========================================================================

it('enforces numeric NIM/NID, angkatan+1, clearable bidang_keahlian, and InformasiTA API notification parity (T-99, T-100)', function () {
    $this->withoutVite();

    $admin = Admin::factory()->create();
    $headers = authHeaders($admin->user);
    $session = w12AdminSession($admin);
    $nextYear = (int) date('Y') + 1;

    // Non-numeric NIM/NID rejected on API & Web
    $this->withHeaders($headers)->postJson('/api/v1/admin/mahasiswa', [
        'nama'     => 'Mhs Invalid',
        'email'    => 'mhs.invalid@example.com',
        'password' => 'password123',
        'nim'      => 'ABC123',
        'prodi'    => 'Teknik Informatika',
        'angkatan' => $nextYear,
    ])->assertStatus(422)->assertJsonValidationErrors(['nim']);

    // Valid angkatan = date('Y') + 1 and custom prodi accepted
    $createMhs = $this->withHeaders($headers)->postJson('/api/v1/admin/mahasiswa', [
        'nama'     => 'Mhs Valid',
        'email'    => 'mhs.valid@example.com',
        'password' => 'password123',
        'nim'      => '3312500001',
        'prodi'    => 'Sains Data Terapan',
        'angkatan' => $nextYear,
    ]);
    $createMhs->assertStatus(201);

    // Dynamic prodi appears in Web filter options
    $this->flushHeaders()->withSession($session)->get('/admin/mahasiswa')
        ->assertOk()
        ->assertSee('Sains Data Terapan');

    // Clearing bidang_keahlian persists via API update, while changing NID to non-numeric is rejected
    $dosen = Dosen::factory()->create(['bidang_keahlian' => 'Robotics']);
    $this->withHeaders($headers)->putJson("/api/v1/admin/dosen/{$dosen->dosen_id}", [
        'nid' => 'INVALID-NID',
    ])->assertStatus(422)->assertJsonValidationErrors(['nid']);

    $this->withHeaders($headers)->putJson("/api/v1/admin/dosen/{$dosen->dosen_id}", [
        'bidang_keahlian' => null,
    ])->assertOk();
    expect($dosen->fresh()->bidang_keahlian)->toBeNull();

    // T-100: Scheduled future InformasiTA must NOT emit notifications immediately
    $mhsTarget = Mahasiswa::factory()->create();

    $futureRes = $this->withHeaders($headers)->postJson('/api/v1/admin/informasi-ta', [
        'kategori'       => 'pengumuman',
        'judul'          => 'Pengumuman Masa Depan',
        'konten_or_file' => 'Akan rilis minggu depan.',
        'published_at'   => now()->addDays(5)->toDateTimeString(),
    ])->assertStatus(201);

    $futureId = $futureRes->json('data.info_id');
    expect(Notifikasi::where('ref_tabel', 'informasi_ta')->where('ref_id', $futureId)->count())->toBe(0);

    // Publishing now dispatches notification, editing updates it, unpublishing deletes it
    $this->withHeaders($headers)->putJson("/api/v1/admin/informasi-ta/{$futureId}", [
        'kategori'       => 'pengumuman',
        'judul'          => 'Pengumuman Terbit Sekarang',
        'konten_or_file' => 'Sudah resmi terbit.',
        'published_at'   => now()->subMinute()->toDateTimeString(),
    ])->assertOk();

    expect(Notifikasi::where('ref_tabel', 'informasi_ta')->where('ref_id', $futureId)->count())->toBeGreaterThanOrEqual(1);

    $this->withHeaders($headers)->putJson("/api/v1/admin/informasi-ta/{$futureId}", [
        'kategori'       => 'pengumuman',
        'judul'          => 'Pengumuman Terbit Revisi',
        'konten_or_file' => 'Konten revisi terbaru.',
        'published_at'   => now()->subMinute()->toDateTimeString(),
    ])->assertOk();

    $notif = Notifikasi::where('ref_tabel', 'informasi_ta')
        ->where('ref_id', $futureId)
        ->where('user_id', $mhsTarget->user_id)
        ->first();
    expect($notif?->judul)->toBe('Informasi TA: Pengumuman Terbit Revisi')
        ->and($notif?->pesan)->toBe('Konten revisi terbaru.');

    // Unpublish removes stale notifications
    $this->withHeaders($headers)->putJson("/api/v1/admin/informasi-ta/{$futureId}", [
        'kategori'       => 'pengumuman',
        'judul'          => 'Pengumuman Terbit Revisi',
        'konten_or_file' => 'Konten revisi terbaru.',
        'published_at'   => null,
    ])->assertOk();

    expect(Notifikasi::where('ref_tabel', 'informasi_ta')->where('ref_id', $futureId)->count())->toBe(0);
});

// =========================================================================
// T-101, T-102 & T-103: PeriodeLibur CRUD, View Polish & Chatbot Query Opt
// =========================================================================

it('supports PeriodeLibur Web & API CRUD, child titles, null sinyal guard, and batched chatbot analytics (T-101, T-102, T-103)', function () {
    $this->withoutVite();

    $admin = Admin::factory()->create();
    $session = w12AdminSession($admin);
    $headers = authHeaders($admin->user);

    // T-101: Web CRUD
    $this->withSession($session)->post('/admin/periode-libur', [
        'mulai'      => '2026-12-20',
        'selesai'    => '2026-12-10', // invalid range
        'keterangan' => 'Invalid Range',
    ])->assertSessionHasErrors('selesai');

    $this->withSession($session)->post('/admin/periode-libur', [
        'mulai'      => '2026-12-20',
        'selesai'    => '2027-01-05',
        'keterangan' => 'Libur Akhir Tahun',
    ])->assertRedirect('/admin/periode-libur');

    $libur = PeriodeLibur::where('keterangan', 'Libur Akhir Tahun')->firstOrFail();

    $this->withSession($session)->get('/admin/periode-libur')
        ->assertOk()
        ->assertSee('Libur Akhir Tahun')
        ->assertSee('<title>Periode Libur Akademik - TAssist Admin</title>', false);

    $this->withSession($session)->put("/admin/periode-libur/{$libur->periode_libur_id}", [
        'mulai'      => '2026-12-21',
        'selesai'    => '2027-01-06',
        'keterangan' => 'Libur Nataru Revisi',
    ])->assertRedirect('/admin/periode-libur');

    expect($libur->fresh()->keterangan)->toBe('Libur Nataru Revisi');

    // T-101: API CRUD
    $apiStore = $this->withHeaders($headers)->postJson('/api/v1/admin/periode-libur', [
        'mulai'      => '2027-04-01',
        'selesai'    => '2027-04-07',
        'keterangan' => 'Libur Lebaran',
    ])->assertStatus(201);

    $apiLiburId = $apiStore->json('data.periode_libur_id');

    $this->withHeaders($headers)->getJson('/api/v1/admin/periode-libur')
        ->assertOk()
        ->assertSee('Libur Lebaran');

    $this->withHeaders($headers)->deleteJson("/api/v1/admin/periode-libur/{$apiLiburId}")
        ->assertOk();

    expect(PeriodeLibur::find($apiLiburId))->toBeNull();

    // T-102: Trend view handles null sinyal safely and renders child title
    $bimbingan = Bimbingan::factory()->create();
    DB::table('risiko_snapshot')->insert([
        'bimbingan_id'   => $bimbingan->bimbingan_id,
        'skor'           => 20,
        'level'          => 'aman',
        'sinyal'         => json_encode([]),
        'tanggal_hitung' => now()->toDateString(),
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $this->flushHeaders()->withSession($session)
        ->get("/admin/analytics/trend/{$bimbingan->bimbingan_id}")
        ->assertOk()
        ->assertSee('<title>Tren Risiko Bimbingan - TAssist Admin</title>', false);

    // T-103: Chatbot unanswered groups identical questions and executes constant queries (no N+1)
    $mhs = Mahasiswa::factory()->create();
    $conv = ChatbotPercakapan::create(['user_id' => $mhs->user_id, 'judul' => 'Batch Test']);
    for ($i = 0; $i < 6; $i++) {
        ChatbotPesan::create(['percakapan_id' => $conv->id, 'role' => 'user', 'pesan' => 'Bagaimana aturan cetak hardcover?']);
        ChatbotPesan::create(['percakapan_id' => $conv->id, 'role' => 'assistant', 'pesan' => 'Maaf, saya tidak memiliki informasi.', 'sumber' => null]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $unansweredApi = $this->withHeaders($headers)->getJson('/api/v1/admin/chatbot/analytics/unanswered');
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $unansweredApi->assertOk();
    $matched = collect($unansweredApi->json('data'))->firstWhere('pertanyaan', 'Bagaimana aturan cetak hardcover?');
    expect($matched)->not->toBeNull()
        ->and($matched['jumlah'])->toBe(6)
        ->and($queryCount)->toBeLessThanOrEqual(6);
});
