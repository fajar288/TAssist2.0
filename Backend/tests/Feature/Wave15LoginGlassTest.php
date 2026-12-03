<?php

it('ships static login background image in public/images for deployment persistence', function () {
    expect(file_exists(public_path('images/login-bg.webp')))->toBeTrue();
});

it('renders Admin and Dosen login pages in fixed dark glass mode without header, theme toggle, or footer text', function () {
    $this->withoutVite();

    foreach ([
        '/admin/login' => ['Masuk Admin', 'Masuk ke Portal Admin'],
        '/dosen/login' => ['Masuk Dosen', 'Masuk ke Portal Dosen'],
    ] as $uri => [$heading, $submitLabel]) {
        $response = $this->get($uri);

        $response->assertOk()
            ->assertSee('<html lang="id" data-theme="dark">', false)
            ->assertSee('tassist-login-stage', false)
            ->assertSee('tassist-login-glass', false)
            ->assertSee('images/login-bg.webp', false)
            ->assertSee($heading)
            ->assertSee($submitLabel)
            ->assertDontSee('<header', false)
            ->assertDontSee('<footer', false)
            ->assertDontSee('theme-switcher-button', false)
            ->assertDontSee('toggleTAssistTheme', false)
            ->assertDontSee('Akses khusus administrator', false)
            ->assertDontSee('Akses khusus dosen pembimbing', false)
            ->assertDontSee('blur-3xl', false)
            ->assertDontSee('—', false);
    }
});

it('compiles login glassmorphism utilities in built Vite CSS', function () {
    $manifestPath = public_path('build/manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    $cssFile = public_path('build/' . $manifest['resources/css/app.css']['file']);
    expect(file_exists($cssFile))->toBeTrue();

    $cssContent = (string) file_get_contents($cssFile);
    expect($cssContent)->toContain('tassist-login-glass')
        ->toContain('backdrop-filter');
});
