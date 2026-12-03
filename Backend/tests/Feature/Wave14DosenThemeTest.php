<?php

use App\Models\Bimbingan;
use App\Models\ChecklistProgress;
use App\Models\DokumenTA;
use App\Models\Dosen;
use App\Models\JadwalBimbingan;
use App\Models\Mahasiswa;
use App\Models\PermohonanBimbingan;
use App\Models\ProgresTA;
use App\Models\VersiDokumen;

it('renders the Dosen login page with light theme default, Poppins stack, and zero antislop tokens', function () {
    $this->withoutVite();

    $response = $this->get('/dosen/login');

    $response->assertOk()
        ->assertSee('<html lang="id"', false)
        ->assertSee("localStorage.getItem('tassist-theme') || 'light'", false)
        ->assertSee('Portal Dosen')
        ->assertDontSee('font-family: Inter', false)
        ->assertDontSee('Instrument Sans', false)
        ->assertDontSee('blur-3xl', false)
        ->assertDontSee('rounded-[', false)
        ->assertDontSee('font-black', false)
        ->assertDontSee('👁️', false)
        ->assertDontSee('🙈', false)
        ->assertDontSee('—', false);
});

it('renders all authenticated Dosen web routes with unified AppTheme markup and zero legacy tokens', function () {
    $this->withoutVite();

    $dosen = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    $permohonan = PermohonanBimbingan::factory()
        ->forMahasiswa($mahasiswa)
        ->forDosen($dosen)
        ->create();
    $bimbingan = Bimbingan::factory()
        ->untuk($mahasiswa, $dosen)
        ->create();
    $jadwal = JadwalBimbingan::factory()
        ->forBimbingan($bimbingan)
        ->create();
    $dokumen = DokumenTA::factory()
        ->forBimbingan($bimbingan)
        ->create();
    VersiDokumen::factory()
        ->forDokumen($dokumen, 1)
        ->create(['uploader_user_id' => $mahasiswa->user_id]);
    $progres = ProgresTA::factory()
        ->forBimbingan($bimbingan)
        ->create(['updated_dosen_id' => $dosen->dosen_id]);
    ChecklistProgress::factory()->create([
        'progress_id' => $progres->progress_id,
    ]);

    $this->post('/dosen/login', [
        'email'    => $dosen->user->email,
        'password' => 'password123',
    ])->assertRedirect(route('dosen.dashboard'));

    $routes = [
        '/dosen/dashboard',
        '/dosen/permohonan',
        "/dosen/permohonan/{$permohonan->permohonan_id}",
        '/dosen/mahasiswa-bimbingan',
        "/dosen/mahasiswa-bimbingan/{$bimbingan->bimbingan_id}",
        '/dosen/jadwal',
        '/dosen/jadwal/create',
        "/dosen/jadwal/{$jadwal->jadwal_id}",
        '/dosen/dokumen',
        "/dosen/dokumen/{$dokumen->dokumen_id}",
        '/dosen/progress-checklist',
        "/dosen/progress-checklist/{$bimbingan->bimbingan_id}",
    ];

    foreach ($routes as $uri) {
        $response = $this->get($uri);

        $response->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('id="main-content"', false)
            ->assertSee("localStorage.getItem('tassist-theme') || 'light'", false)
            ->assertDontSee('font-family: Inter', false)
            ->assertDontSee('Instrument Sans', false)
            ->assertDontSee('blur-3xl', false)
            ->assertDontSee('rounded-[', false)
            ->assertDontSee('font-black', false)
            ->assertDontSee('✅', false)
            ->assertDontSee('⏳', false)
            ->assertDontSee('👁️', false)
            ->assertDontSee('🙈', false)
            ->assertDontSee('—', false);
    }
});

it('bundles self-hosted Poppins assets in Vite build manifest for Dosen and Admin portals', function () {
    $manifestPath = public_path('build/manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    expect($manifest)->toBeArray()
        ->toHaveKey('resources/css/app.css')
        ->toHaveKey('resources/js/app.js');

    $cssFile = public_path('build/' . $manifest['resources/css/app.css']['file']);
    expect(file_exists($cssFile))->toBeTrue();

    $cssContent = (string) file_get_contents($cssFile);
    expect($cssContent)->toContain('Poppins')
        ->toContain('--color-primary');
});
