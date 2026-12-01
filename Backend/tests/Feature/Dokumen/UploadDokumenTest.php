<?php
// tests/Feature/Dokumen/UploadDokumenTest.php

use App\Models\Bimbingan;
use App\Models\DokumenTA;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\VersiDokumen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('dokumen');
    Storage::fake('public');
});

it('uploads a document for a student with an active bimbingan', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    $bimbingan = Bimbingan::factory()->untuk($mahasiswa, $dosen)->create();

    $response = $this->withHeaders(authHeaders($mahasiswa->user))
        ->postJson('/api/v1/mahasiswa/dokumen', [
            'jenis_dokumen'  => 'proposal',
            'judul_dokumen'  => 'Proposal Tugas Akhir',
            'deskripsi'      => 'Versi pertama proposal.',
            'catatan_revisi' => 'Mohon ditinjau.',
            'file'           => UploadedFile::fake()->create('proposal-ta.pdf', 200, 'application/pdf'),
        ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Dokumen berhasil diunggah')
        ->assertJsonPath('data.jenis_dokumen', 'proposal')
        ->assertJsonPath('data.judul_dokumen', 'Proposal Tugas Akhir')
        ->assertJsonPath('data.versi.nomor_versi', 1)
        ->assertJsonPath('data.versi.status_versi', 'diajukan')
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'dokumen_id',
                'jenis_dokumen',
                'judul_dokumen',
                'deskripsi',
                'versi' => [
                    'versi_id',
                    'dokumen_id',
                    'nomor_versi',
                    'file_name',
                    'file_extension',
                    'is_pdf',
                    'file_url',
                    'catatan_revisi',
                    'status_versi',
                    'uploaded_at',
                ],
            ],
        ]);

    $dokumen = DokumenTA::first();

    expect($dokumen)->not->toBeNull()
        ->and($dokumen->bimbingan_id)->toBe($bimbingan->bimbingan_id)
        ->and($dokumen->judul_dokumen)->toBe('Proposal Tugas Akhir');

    $versi = VersiDokumen::first();

    expect($versi)->not->toBeNull()
        ->and($versi->dokumen_id)->toBe($dokumen->dokumen_id)
        ->and($versi->uploader_user_id)->toBe($mahasiswa->user_id)
        ->and($versi->nomor_versi)->toBe(1)
        ->and($versi->status_versi)->toBe('diajukan')
        ->and($versi->file_url_or_path)->toStartWith('dokumen_ta/'.$bimbingan->bimbingan_id.'/')
        ->and($versi->file_url_or_path)->toEndWith('proposal-ta.pdf');

    Storage::disk('dokumen')->assertExists($versi->file_url_or_path);
    Storage::disk('public')->assertMissing($versi->file_url_or_path);

    // The response exposes a signed URL for the private dokumen disk, not /storage/.
    expect($response->json('data.versi.is_pdf'))->toBeTrue()
        ->and($response->json('data.versi.file_extension'))->toBe('pdf')
        ->and($response->json('data.versi.file_url'))->toBeString()->toContain("/api/v1/dokumen/{$versi->versi_id}/file?expires=");

    // The supervising professor is notified.
    $this->assertDatabaseHas('notifikasi', [
        'user_id'         => $dosen->user_id,
        'tipe_notifikasi' => 'upload_dokumen',
        'ref_tabel'       => 'dokumen_ta',
        'ref_id'          => $dokumen->dokumen_id,
    ]);
});

it('rejects an upload when the student has no active bimbingan', function () {
    $mahasiswa = Mahasiswa::factory()->create();

    $response = $this->withHeaders(authHeaders($mahasiswa->user))
        ->postJson('/api/v1/mahasiswa/dokumen', [
            'jenis_dokumen' => 'proposal',
            'judul_dokumen' => 'Proposal Tugas Akhir',
            'file'          => UploadedFile::fake()->create('proposal-ta.pdf', 200, 'application/pdf'),
        ]);

    $response->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Anda tidak memiliki bimbingan aktif. Upload dokumen tidak diizinkan.');

    $this->assertDatabaseCount('dokumen_ta', 0);
    $this->assertDatabaseCount('versi_dokumen', 0);
    expect(Storage::disk('dokumen')->allFiles())->toBe([]);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('rejects an upload when the bimbingan is no longer active', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();

    Bimbingan::factory()->untuk($mahasiswa, $dosen)->selesai()->create();

    $response = $this->withHeaders(authHeaders($mahasiswa->user))
        ->postJson('/api/v1/mahasiswa/dokumen', [
            'jenis_dokumen' => 'proposal',
            'judul_dokumen' => 'Proposal Tugas Akhir',
            'file'          => UploadedFile::fake()->create('proposal-ta.pdf', 200, 'application/pdf'),
        ]);

    $response->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Anda tidak memiliki bimbingan aktif. Upload dokumen tidak diizinkan.');

    $this->assertDatabaseCount('dokumen_ta', 0);
    expect(Storage::disk('dokumen')->allFiles())->toBe([]);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('requires a file and the mandatory metadata', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    Bimbingan::factory()->untuk($mahasiswa, $dosen)->create();

    $response = $this->withHeaders(authHeaders($mahasiswa->user))
        ->postJson('/api/v1/mahasiswa/dokumen', []);

    $response->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Validasi gagal')
        ->assertJsonValidationErrors(['jenis_dokumen', 'judul_dokumen', 'file']);

    $this->assertDatabaseCount('dokumen_ta', 0);
});

it('forbids a dosen from using the mahasiswa upload endpoint', function () {
    $dosen = Dosen::factory()->create();

    $this->withHeaders(authHeaders($dosen->user))
        ->postJson('/api/v1/mahasiswa/dokumen', [
            'jenis_dokumen' => 'proposal',
            'judul_dokumen' => 'Proposal Tugas Akhir',
            'file'          => UploadedFile::fake()->create('proposal-ta.pdf', 200, 'application/pdf'),
        ])
        ->assertForbidden()
        ->assertJsonPath('success', false);

    $this->assertDatabaseCount('dokumen_ta', 0);
});

it('serves uploaded PDF end-to-end via signed URL from private dokumen disk', function () {
    $dosen     = Dosen::factory()->create();
    $mahasiswa = Mahasiswa::factory()->create();
    Bimbingan::factory()->untuk($mahasiswa, $dosen)->create();

    $uploadRes = $this->withHeaders(authHeaders($mahasiswa->user))
        ->postJson('/api/v1/mahasiswa/dokumen', [
            'jenis_dokumen' => 'bab1',
            'judul_dokumen' => 'Bab 1 Pendahuluan',
            'file'          => UploadedFile::fake()->create('bab 1 (final).pdf', 120, 'application/pdf'),
        ]);

    $uploadRes->assertCreated();
    $versiId   = $uploadRes->json('data.versi.versi_id');
    $signedUrl = $uploadRes->json('data.versi.file_url');

    expect($uploadRes->json('data.versi.file_name'))->not->toContain(' ')
        ->and($uploadRes->json('data.versi.is_pdf'))->toBeTrue();

    // Fetch file directly using the signed URL (no auth header)
    $pathWithQuery = parse_url($signedUrl, PHP_URL_PATH) . '?' . parse_url($signedUrl, PHP_URL_QUERY);
    $fileRes = $this->get($pathWithQuery);

    $fileRes->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($fileRes->headers->get('Content-Disposition'))->toStartWith('inline');

    // Non-PDF upload should return attachment disposition & is_pdf = false
    $docRes = $this->withHeaders(authHeaders($mahasiswa->user))
        ->postJson("/api/v1/mahasiswa/dokumen/{$uploadRes->json('data.dokumen_id')}/versi", [
            'file' => UploadedFile::fake()->create('lampiran.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);

    $docRes->assertCreated()
        ->assertJsonPath('data.is_pdf', false)
        ->assertJsonPath('data.file_extension', 'docx');

    $docSignedUrl = $docRes->json('data.file_url');
    $docPath = parse_url($docSignedUrl, PHP_URL_PATH) . '?' . parse_url($docSignedUrl, PHP_URL_QUERY);
    $docFileRes = $this->get($docPath);

    $docFileRes->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($docFileRes->headers->get('Content-Disposition'))->toStartWith('attachment;');
});
