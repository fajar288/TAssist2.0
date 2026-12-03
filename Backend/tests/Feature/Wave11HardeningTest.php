<?php

use App\Exports\RiwayatBimbinganExport;
use App\Models\AnotasiDokumen;
use App\Models\BeritaAcara;
use App\Models\Bimbingan;
use App\Models\ChecklistProgress;
use App\Models\DokumenTA;
use App\Models\Dosen;
use App\Models\JadwalBimbingan;
use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use App\Models\PermohonanBimbingan;
use App\Models\ProgresTA;
use App\Models\VersiDokumen;
use App\Services\BeritaAcaraService;
use App\Services\SupervisorRecommendationService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

it('includes dokumen_id, file metadata, and judul_dokumen in version & summary payloads (T-84, T-85)', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    $bimbingan = Bimbingan::factory()->untuk($mahasiswa, $dosen)->create();
    $dokumen   = DokumenTA::factory()->forBimbingan($bimbingan)->create([
        'judul_dokumen' => 'Bab 2 Tinjauan Pustaka',
    ]);
    $versi = VersiDokumen::factory()->forDokumen($dokumen, 1)->create([
        'uploader_user_id' => $mahasiswa->user_id,
        'file_url_or_path' => 'dokumen_ta/bab2.pdf',
    ]);

    $mhsRes = $this->withHeaders(authHeaders($mahasiswa->user))
        ->getJson("/api/v1/mahasiswa/dokumen/{$dokumen->dokumen_id}/versi");

    $mhsRes->assertOk()
        ->assertJsonPath('data.versi.data.0.dokumen_id', $dokumen->dokumen_id)
        ->assertJsonPath('data.versi.data.0.file_name', 'bab2.pdf')
        ->assertJsonPath('data.versi.data.0.file_extension', 'pdf')
        ->assertJsonPath('data.versi.data.0.is_pdf', true);

    auth()->forgetGuards();

    $dsnRes = $this->withHeaders(authHeaders($dosen->user))
        ->getJson("/api/v1/dosen/dokumen/{$dokumen->dokumen_id}/versi");

    $dsnRes->assertOk()
        ->assertJsonPath('data.versi.data.0.dokumen_id', $dokumen->dokumen_id)
        ->assertJsonPath('data.versi.data.0.is_pdf', true);

    auth()->forgetGuards();

    $sumRes = $this->withHeaders(authHeaders($mahasiswa->user))
        ->getJson("/api/v1/dokumen/{$dokumen->dokumen_id}/anotasi-summary");

    $sumRes->assertOk()
        ->assertJsonPath('data.judul_dokumen', 'Bab 2 Tinjauan Pustaka');
});

it('rejects markRevised and resolve on reply annotations with 422 (T-86)', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    $bimbingan = Bimbingan::factory()->untuk($mahasiswa, $dosen)->create();
    $dokumen   = DokumenTA::factory()->forBimbingan($bimbingan)->create();
    $versi     = VersiDokumen::factory()->forDokumen($dokumen)->create([
        'file_url_or_path'       => 'dokumen_ta/v1.pdf',
        'jumlah_anotasi_terbuka' => 1,
    ]);
    $root = AnotasiDokumen::factory()->create([
        'versi_id' => $versi->versi_id,
        'dosen_id' => $dosen->dosen_id,
        'user_id'  => $dosen->user_id,
        'status'   => 'open',
    ]);
    $reply = AnotasiDokumen::factory()->create([
        'versi_id'  => $versi->versi_id,
        'dosen_id'  => null,
        'user_id'   => $mahasiswa->user_id,
        'parent_id' => $root->anotasi_id,
        'status'    => 'open',
    ]);

    $this->withHeaders(authHeaders($mahasiswa->user))
        ->putJson("/api/v1/mahasiswa/anotasi/{$reply->anotasi_id}/revised")
        ->assertStatus(422);

    auth()->forgetGuards();

    $this->withHeaders(authHeaders($dosen->user))
        ->putJson("/api/v1/dosen/anotasi/{$reply->anotasi_id}/resolved")
        ->assertStatus(422);

    expect($versi->fresh()->jumlah_anotasi_terbuka)->toBe(1);
});

it('maps Berita Acara snapshot fields from nama_item, prodi, and judul_ta (T-88)', function () {
    $dosen = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create([
        'prodi'    => 'Sistem Informasi',
        'judul_ta' => 'Analisis Sentimen Akademik',
    ]);
    $permohonan = PermohonanBimbingan::factory()->diterima()->create([
        'mahasiswa_id' => $mahasiswa->mahasiswa_id,
        'dosen_id'     => $dosen->dosen_id,
        'topik_ta'     => 'Topik Fallback',
    ]);
    $bimbingan = Bimbingan::factory()->untuk($mahasiswa, $dosen)->create([
        'permohonan_id' => $permohonan->permohonan_id,
    ]);
    $progres = ProgresTA::factory()->create([
        'bimbingan_id'     => $bimbingan->bimbingan_id,
        'updated_dosen_id' => $dosen->dosen_id,
        'persentase'       => 50,
    ]);
    ChecklistProgress::factory()->create([
        'progress_id' => $progres->progress_id,
        'nama_item'   => 'Finalisasi Bab 3',
        'is_selesai'  => true,
    ]);

    $snapshot = app(BeritaAcaraService::class)->buildSnapshot(
        $bimbingan,
        now()->subMonth()->toDateString(),
        now()->toDateString()
    );

    expect($snapshot['mahasiswa']['program_studi'])->toBe('Sistem Informasi')
        ->and($snapshot['supervisi']['judul_ta'])->toBe('Analisis Sentimen Akademik')
        ->and($snapshot['progres']['checklist'][0]['tugas'])->toBe('Finalisasi Bab 3');
});

it('supports two-way schedule confirmation by mahasiswa (T-91)', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    $bimbingan = Bimbingan::factory()->untuk($mahasiswa, $dosen)->create();

    $jadwal = JadwalBimbingan::factory()->create([
        'bimbingan_id'      => $bimbingan->bimbingan_id,
        'pengaju_user_id'   => $dosen->user_id,
        'status_konfirmasi' => 'menunggu',
        'mode'              => 'online',
    ]);

    $res = $this->withHeaders(authHeaders($mahasiswa->user))
        ->putJson("/api/v1/mahasiswa/jadwal/{$jadwal->jadwal_id}/konfirmasi", [
            'status_konfirmasi' => 'dikonfirmasi',
        ]);

    $res->assertOk()
        ->assertJsonPath('data.status_konfirmasi', 'dikonfirmasi');

    expect($jadwal->fresh()->status_konfirmasi)->toBe('dikonfirmasi')
        ->and(Notifikasi::where('user_id', $dosen->user_id)->where('tipe_notifikasi', 'konfirmasi_jadwal')->exists())->toBeTrue();

    // Self-submitted schedule cannot be confirmed by mahasiswa
    $selfJadwal = JadwalBimbingan::factory()->create([
        'bimbingan_id'      => $bimbingan->bimbingan_id,
        'pengaju_user_id'   => $mahasiswa->user_id,
        'status_konfirmasi' => 'menunggu',
    ]);

    $this->withHeaders(authHeaders($mahasiswa->user))
        ->putJson("/api/v1/mahasiswa/jadwal/{$selfJadwal->jadwal_id}/konfirmasi", [
            'status_konfirmasi' => 'dikonfirmasi',
        ])
        ->assertStatus(422);
});

it('returns student email, meeting_count, and task stats in dosen mahasiswaBimbingan (T-93)', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    $bimbingan = Bimbingan::factory()->untuk($mahasiswa, $dosen)->create();
    $progres   = ProgresTA::factory()->create([
        'bimbingan_id'     => $bimbingan->bimbingan_id,
        'updated_dosen_id' => $dosen->dosen_id,
        'persentase'       => 1,
    ]);
    ChecklistProgress::factory()->create(['progress_id' => $progres->progress_id, 'is_selesai' => true]);
    ChecklistProgress::factory()->create(['progress_id' => $progres->progress_id, 'is_selesai' => false]);
    JadwalBimbingan::factory()->create([
        'bimbingan_id'      => $bimbingan->bimbingan_id,
        'pengaju_user_id'   => $mahasiswa->user_id,
        'status_konfirmasi' => 'dikonfirmasi',
    ]);
    JadwalBimbingan::factory()->create([
        'bimbingan_id'      => $bimbingan->bimbingan_id,
        'pengaju_user_id'   => $mahasiswa->user_id,
        'status_konfirmasi' => 'menunggu',
    ]);

    $res = $this->withHeaders(authHeaders($dosen->user))
        ->getJson('/api/v1/dosen/mahasiswa-bimbingan');

    $res->assertOk()
        ->assertJsonPath('data.data.0.mahasiswa.email', $mahasiswa->user->email)
        ->assertJsonPath('data.data.0.meeting_count', 1)
        ->assertJsonPath('data.data.0.task_count', 2)
        ->assertJsonPath('data.data.0.task_completed', 1);
});

it('preserves external https avatar URLs in daftarDosen and recommendation service (T-94, T-113)', function () {
    $mahasiswa = Mahasiswa::factory()->create();
    $dosen     = Dosen::factory()->create([
        'bidang_keahlian' => 'Machine Learning dan NLP',
        'kuota_bimbingan' => 5,
    ]);
    $externalUrl = 'https://lh3.googleusercontent.com/a/example-avatar';
    $dosen->user->update(['avatar' => $externalUrl]);

    $listRes = $this->withHeaders(authHeaders($mahasiswa->user))
        ->getJson('/api/v1/mahasiswa/dosen');

    $listRes->assertOk()
        ->assertJsonPath('data.data.0.avatar', $externalUrl);

    $rec = app(SupervisorRecommendationService::class)->recommend('Machine Learning');
    expect($rec['rekomendasi'][0]['avatar'])->toBe($externalUrl);

    auth()->forgetGuards();

    // Updating dosen profile without touching avatar keeps external URL intact
    $this->withHeaders(authHeaders($dosen->user))
        ->putJson('/api/v1/dosen/profile', ['bidang_keahlian' => 'AI & Data'])
        ->assertOk()
        ->assertJsonPath('data.user.avatar', $externalUrl);
});

it('enforces supervision isAktif guards on annotation, checklist, and feedback mutations (T-111)', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    $bimbingan = Bimbingan::factory()->untuk($mahasiswa, $dosen)->selesai()->create();
    $dokumen   = DokumenTA::factory()->forBimbingan($bimbingan)->create();
    $versi     = VersiDokumen::factory()->forDokumen($dokumen)->create([
        'file_url_or_path' => 'dokumen_ta/closed.pdf',
    ]);
    $anotasi = AnotasiDokumen::factory()->create([
        'versi_id' => $versi->versi_id,
        'dosen_id' => $dosen->dosen_id,
        'user_id'  => $dosen->user_id,
        'status'   => 'open',
    ]);
    $progres = ProgresTA::factory()->create([
        'bimbingan_id'     => $bimbingan->bimbingan_id,
        'updated_dosen_id' => $dosen->dosen_id,
    ]);
    $checklist = ChecklistProgress::factory()->create([
        'progress_id' => $progres->progress_id,
    ]);

    // Annotations rejected on closed bimbingan
    $this->withHeaders(authHeaders($dosen->user))
        ->postJson('/api/v1/dosen/anotasi', [
            'versi_id' => $versi->versi_id,
            'halaman'  => 1,
            'x'        => 0.2,
            'y'        => 0.2,
            'tipe'     => 'komentar',
            'konten'   => 'Blocked',
        ])->assertStatus(422);

    auth()->forgetGuards();

    $this->withHeaders(authHeaders($mahasiswa->user))
        ->putJson("/api/v1/mahasiswa/anotasi/{$anotasi->anotasi_id}/revised")
        ->assertStatus(422);

    auth()->forgetGuards();

    $this->withHeaders(authHeaders($dosen->user))
        ->putJson("/api/v1/dosen/anotasi/{$anotasi->anotasi_id}/resolved")
        ->assertStatus(422);

    auth()->forgetGuards();

    $this->withHeaders(authHeaders($mahasiswa->user))
        ->postJson("/api/v1/mahasiswa/anotasi/{$anotasi->anotasi_id}/reply", ['konten' => 'Reply'])
        ->assertStatus(422);

    auth()->forgetGuards();

    // Checklist mutations rejected on closed bimbingan (API + Web)
    $this->withHeaders(authHeaders($dosen->user))
        ->postJson("/api/v1/dosen/progres/{$progres->progress_id}/checklist", [
            'nama_item' => 'Blocked item',
        ])->assertStatus(422);

    $this->withHeaders(authHeaders($dosen->user))
        ->putJson("/api/v1/dosen/checklist/{$checklist->checklist_id}", [
            'nama_item'  => 'Updated',
            'is_selesai' => true,
        ])->assertStatus(422);

    $this->withHeaders(authHeaders($dosen->user))
        ->deleteJson("/api/v1/dosen/checklist/{$checklist->checklist_id}")
        ->assertStatus(422);

    // Feedback rejected on closed bimbingan
    $this->withHeaders(authHeaders($dosen->user))
        ->postJson('/api/v1/dosen/feedback', [
            'versi_id' => $versi->versi_id,
            'komentar' => 'Closed feedback',
        ])->assertStatus(422);
});

it('prevents duplicate permohonan acceptance exceeding kuota (T-110)', function () {
    $dosen = Dosen::factory()->create(['kuota_bimbingan' => 1]);
    $mhs1  = Mahasiswa::factory()->create();
    $mhs2  = Mahasiswa::factory()->create();

    $p1 = PermohonanBimbingan::factory()->create([
        'mahasiswa_id' => $mhs1->mahasiswa_id,
        'dosen_id'     => $dosen->dosen_id,
        'status'       => 'menunggu',
    ]);
    $p2 = PermohonanBimbingan::factory()->create([
        'mahasiswa_id' => $mhs2->mahasiswa_id,
        'dosen_id'     => $dosen->dosen_id,
        'status'       => 'menunggu',
    ]);

    $this->withHeaders(authHeaders($dosen->user))
        ->putJson("/api/v1/dosen/permohonan/{$p1->permohonan_id}/terima")
        ->assertOk();

    $this->withHeaders(authHeaders($dosen->user))
        ->putJson("/api/v1/dosen/permohonan/{$p2->permohonan_id}/terima")
        ->assertStatus(422);
});

it('throttles repeated login and Berita Acara PIN approval attempts (T-112)', function () {
    $dosen     = Dosen::factory()->create(['pin' => Hash::make('123456')]);
    $mahasiswa = Mahasiswa::factory()->create();
    $bimbingan = Bimbingan::factory()->untuk($mahasiswa, $dosen)->selesai()->create();
    $ba        = BeritaAcara::factory()->create(['bimbingan_id' => $bimbingan->bimbingan_id]);

    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/v1/login', [
            'email'    => 'brute@test.ac.id',
            'password' => 'wrong-pass',
        ])->assertStatus(401);
    }

    $this->postJson('/api/v1/login', [
        'email'    => 'brute@test.ac.id',
        'password' => 'wrong-pass',
    ])->assertStatus(429);

    for ($i = 0; $i < 5; $i++) {
        $this->withHeaders(authHeaders($dosen->user))
            ->putJson("/api/v1/dosen/berita-acara/{$ba->berita_acara_id}/approve", [
                'metode' => 'pin',
                'pin'    => '000000',
            ])->assertStatus(422);
    }

    $this->withHeaders(authHeaders($dosen->user))
        ->putJson("/api/v1/dosen/berita-acara/{$ba->berita_acara_id}/approve", [
            'metode' => 'pin',
            'pin'    => '000000',
        ])->assertStatus(429);
});

it('regenerates session on Web Dosen login and supports dibatalkan filter (T-114)', function () {
    $this->withoutVite();

    $dosen = Dosen::factory()->create();
    $mhs   = Mahasiswa::factory()->create();
    Bimbingan::factory()->untuk($mhs, $dosen)->dibatalkan()->create();

    $this->withSession(['_token' => 'fixed'])
        ->post('/dosen/login', [
            'email'    => $dosen->user->email,
            'password' => 'password123',
        ])
        ->assertRedirect(route('dosen.dashboard'));

    $this->get('/dosen/mahasiswa-bimbingan?status=dibatalkan')
        ->assertOk()
        ->assertSee($mhs->user->nama);

    $this->get('/dosen/progress-checklist?status=dibatalkan')
        ->assertOk()
        ->assertSee($mhs->user->nama);

    $this->post('/dosen/logout')->assertRedirect(route('dosen.login'));
});

it('neutralizes Excel formula injection prefixes in RiwayatBimbinganExport (T-115)', function () {
    expect(RiwayatBimbinganExport::sanitizeCell('=CMD|"/C calc"!A0'))->toBe("'=CMD|\"/C calc\"!A0")
        ->and(RiwayatBimbinganExport::sanitizeCell('+SUM(1,2)'))->toBe("'+SUM(1,2)")
        ->and(RiwayatBimbinganExport::sanitizeCell('-1+1'))->toBe("'-1+1")
        ->and(RiwayatBimbinganExport::sanitizeCell('@SUM(A1)'))->toBe("'@SUM(A1)")
        ->and(RiwayatBimbinganExport::sanitizeCell("\t=1+1"))->toBe("'\t=1+1")
        ->and(RiwayatBimbinganExport::sanitizeCell("\r=1+1"))->toBe("'\r=1+1")
        ->and(RiwayatBimbinganExport::sanitizeCell('Normal text'))->toBe('Normal text')
        ->and(RiwayatBimbinganExport::sanitizeCell(42))->toBe(42);
});
