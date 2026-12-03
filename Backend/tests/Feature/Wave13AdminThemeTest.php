<?php

use App\Models\Admin;
use App\Models\BasisPengetahuanTA;
use App\Models\Bimbingan;
use App\Models\Dosen;
use App\Models\InformasiTA;
use App\Models\Mahasiswa;
use App\Models\PeriodeLibur;
use App\Models\RisikoSnapshot;

function w13AdminSession(Admin $admin): array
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

it('aligns app.css tokens with Mobile AppTheme and removes AI-slop styles (T-105, T-108)', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->not->toBeFalse();

    // Self-hosted Poppins + Mobile AppTheme Light & Dark tokens
    expect($css)
        ->toContain("font-family: 'Poppins'")
        ->toContain('--color-bg-main: #F3F5F8;')
        ->toContain('--color-surface: #FFFFFF;')
        ->toContain('--color-surface-variant: #F8FAFC;')
        ->toContain('--color-border: #DCE2EA;')
        ->toContain('--color-input-border: #8592A3;')
        ->toContain('--color-primary: #0D4AA3;')
        ->toContain('--color-gold: #8A5D0A;')
        ->toContain('--color-bg-main: #091322;')
        ->toContain('--color-surface: #101D33;')
        ->toContain('--color-surface-variant: #172642;')
        ->toContain('--color-border: #243656;')
        ->toContain('--color-input-border: #5E779E;')
        ->toContain('--color-primary: #5B93E8;')
        ->toContain('--color-gold: #D4A64A;')
        ->toContain('--radius-sm: 8px;')
        ->toContain('--radius-md: 12px;')
        ->toContain('--radius-lg: 16px;')
        ->toContain('--radius-xl: 24px;')
        ->toContain(':focus-visible')
        ->toContain('cursor: pointer;')
        ->toContain('prefers-reduced-motion: reduce');

    // Old AI-slop tokens & heavy glassmorphism removed
    foreach (['#7C3AED', '#4F46E5', '#6366F1', '#0284C7', '#0EA5E9', '#111827', 'Instrument Sans', 'backdrop-filter: blur(18px)', '—'] as $forbidden) {
        expect($css)->not->toContain($forbidden);
    }

    // Self-hosted Poppins font files exist in Backend/resources/fonts
    foreach (['Poppins-Regular.ttf', 'Poppins-Medium.ttf', 'Poppins-SemiBold.ttf', 'Poppins-Bold.ttf', 'Poppins-ExtraBold.ttf'] as $fontFile) {
        expect(file_exists(resource_path('fonts/' . $fontFile)))->toBeTrue();
    }
});

it('renders all admin pages with unified light-default theme, accessibility hooks, and zero slop tokens (T-106 - T-109)', function () {
    $this->withoutVite();

    // Guest login page
    $loginHtml = $this->get('/admin/login')
        ->assertOk()
        ->assertSee('<html lang="id">', false)
        ->assertSee("localStorage.getItem('tassist-theme') || 'light'", false)
        ->assertSee('Masuk ke Portal Admin')
        ->getContent();

    expect($loginHtml)
        ->not->toContain('blur-3xl')
        ->not->toContain('#7C3AED')
        ->not->toContain('#4F46E5')
        ->not->toContain('—');

    $admin = Admin::factory()->create();
    $mhs = Mahasiswa::factory()->create();
    $dosen = Dosen::factory()->create();
    $bimbingan = Bimbingan::factory()->untuk($mhs, $dosen)->create(['status_bimbingan' => 'aktif']);
    RisikoSnapshot::factory()->create(['bimbingan_id' => $bimbingan->bimbingan_id]);
    InformasiTA::create([
        'admin_id'       => $admin->admin_id,
        'kategori'       => 'pengumuman',
        'judul'          => 'Panduan Wave 13',
        'konten_or_file' => 'Isi panduan Wave 13.',
        'published_at'   => now(),
    ]);
    $kb = BasisPengetahuanTA::create([
        'kategori'  => 'prosedur',
        'judul'     => 'Alur Pendaftaran TA',
        'konten'    => 'Langkah pendaftaran tugas akhir.',
        'tags'      => ['prosedur', 'ta'],
        'is_active' => true,
    ]);
    PeriodeLibur::factory()->create();

    $session = w13AdminSession($admin);

    $adminUrls = [
        '/admin/dashboard',
        '/admin/mahasiswa',
        '/admin/dosen',
        '/admin/supervisor-quota',
        '/admin/informasi-ta',
        '/admin/monitoring/permohonan',
        '/admin/monitoring/bimbingan',
        '/admin/monitoring/jadwal',
        '/admin/monitoring/dokumen',
        '/admin/monitoring/progres',
        '/admin/analytics',
        "/admin/analytics/trend/{$bimbingan->bimbingan_id}",
        '/admin/risiko/konfigurasi',
        '/admin/rekomendasi/konfigurasi',
        '/admin/chatbot-analytics',
        '/admin/basis-pengetahuan',
        '/admin/basis-pengetahuan/create',
        "/admin/basis-pengetahuan/{$kb->id}/edit",
        '/admin/periode-libur',
        '/admin/manage-profile',
        '/admin/search?q=test',
    ];

    $forbiddenTokens = [
        '#7C3AED',
        '#4F46E5',
        '#6366F1',
        '#0EA5E9',
        '#FFB900',
        '#3DDC97',
        '#FF4D4D',
        '#FF5A57',
        'bg-white',
        'rounded-[24px]',
        'rounded-[26px]',
        'rounded-[28px]',
        'border-l-4',
        'Instrument Sans',
        '—',
    ];

    foreach ($adminUrls as $url) {
        $response = $this->withSession($session)->get($url);
        $response->assertOk();
        $html = $response->getContent();

        expect($html)
            ->toContain('<html lang="id">')
            ->toContain('href="#main-content"')
            ->toContain('id="main-content"')
            ->toContain("localStorage.getItem('tassist-theme') || 'light'");

        foreach ($forbiddenTokens as $token) {
            expect($html)->not->toContain($token, "Forbidden token [{$token}] found in {$url}");
        }
    }
});

it('ships built Vite production manifest and bundled CSS with Poppins and Mobile AppTheme colors (T-109)', function () {
    $manifestPath = public_path('build/manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    expect($manifest)->toBeArray()
        ->and($manifest)->toHaveKey('resources/css/app.css');

    $builtCssRel = $manifest['resources/css/app.css']['file'] ?? null;
    expect($builtCssRel)->not->toBeEmpty();

    $builtCssPath = public_path('build/' . $builtCssRel);
    expect(file_exists($builtCssPath))->toBeTrue();

    $builtCss = (string) file_get_contents($builtCssPath);
    expect(strtolower($builtCss))
        ->toContain('poppins')
        ->toContain('#0d4aa3')
        ->toContain('#8a5d0a')
        ->not->toContain('#7c3aed')
        ->not->toContain('#4f46e5')
        ->not->toContain('#0ea5e9');
});
