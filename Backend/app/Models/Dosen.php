<?php
// app/Models/Dosen.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Dosen extends Model
{
    use HasFactory;

    protected $table = 'dosen';
    protected $primaryKey = 'dosen_id';

    protected $fillable = [
        'user_id',
        'nid',
        'pin',
        'bidang_keahlian',
        'kuota_bimbingan',
        'profil_singkat',
    ];

    protected $hidden = [
        'pin',
    ];

    protected $casts = [
        'kuota_bimbingan' => 'integer',
        'created_at'      => 'datetime',
        'updated_at'      => 'datetime',
    ];

    // ==================== RELASI ====================

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function permohonanBimbingan()
    {
        return $this->hasMany(PermohonanBimbingan::class, 'dosen_id', 'dosen_id');
    }

    public function bimbingan()
    {
        return $this->hasMany(Bimbingan::class, 'dosen_id', 'dosen_id');
    }

    public function bimbinganAktif()
    {
        return $this->hasMany(Bimbingan::class, 'dosen_id', 'dosen_id')
                    ->where('status_bimbingan', 'aktif');
    }

    public function bimbinganSelesai()
    {
        return $this->hasMany(Bimbingan::class, 'dosen_id', 'dosen_id')
                    ->where('status_bimbingan', 'selesai');
    }

    public function ketersediaan()
    {
        return $this->hasMany(DosenKetersediaan::class, 'dosen_id', 'dosen_id');
    }

    public function feedbackDokumen()
    {
        return $this->hasMany(FeedbackDokumen::class, 'dosen_id', 'dosen_id');
    }

    public function progresUpdated()
    {
        return $this->hasMany(ProgresTA::class, 'updated_dosen_id', 'dosen_id');
    }

    public function beritaAcara()
    {
        return $this->hasManyThrough(
            BeritaAcara::class,
            Bimbingan::class,
            'dosen_id',
            'bimbingan_id',
            'dosen_id',
            'bimbingan_id'
        );
    }

    // ==================== HELPER ====================

    public function verifyPin(string $pin): bool
    {
        if (!empty($this->pin)) {
            return \Illuminate\Support\Facades\Hash::check($pin, $this->pin) || $this->pin === $pin;
        }

        // Fallback: verifikasi dengan password akun dosen
        if ($this->user && !empty($this->user->password_hash)) {
            return \Illuminate\Support\Facades\Hash::check($pin, $this->user->password_hash);
        }

        return false;
    }

    public function sisaKuota(): int
    {
        $bimbinganAktif = $this->bimbinganAktif()->count();
        return max(0, $this->kuota_bimbingan - $bimbinganAktif);
    }

    public function masihAdaKuota(): bool
    {
        return $this->sisaKuota() > 0;
    }

    /**
     * Atomically update a lecturer's supervision quota while holding a row lock.
     *
     * @return array{status: int, error?: string, dosen?: self, bimbingan_aktif?: int}
     */
    public static function updateKuotaLocked(int $dosenId, int $newKuota): array
    {
        return DB::transaction(function () use ($dosenId, $newKuota) {
            $dosen = self::with('user')
                ->where('dosen_id', $dosenId)
                ->lockForUpdate()
                ->first();

            if (!$dosen) {
                return [
                    'status' => 404,
                    'error'  => 'Data dosen tidak ditemukan.',
                ];
            }

            $bimbinganAktif = $dosen->bimbinganAktif()->count();

            if ($newKuota < $bimbinganAktif) {
                return [
                    'status'          => 422,
                    'error'           => "Kuota tidak bisa dikurangi di bawah jumlah bimbingan aktif saat ini ({$bimbinganAktif}).",
                    'bimbingan_aktif' => $bimbinganAktif,
                ];
            }

            $dosen->update(['kuota_bimbingan' => $newKuota]);

            return [
                'status'          => 200,
                'dosen'           => $dosen->fresh(['user']),
                'bimbingan_aktif' => $bimbinganAktif,
            ];
        });
    }

    /**
     * Atomically delete a lecturer account while holding a row lock if no active supervisions exist.
     *
     * @return array{status: int, error?: string, nama?: string}
     */
    public static function destroyLocked(int $dosenId): array
    {
        return DB::transaction(function () use ($dosenId) {
            $dosen = self::with('user')
                ->where('dosen_id', $dosenId)
                ->lockForUpdate()
                ->first();

            if (!$dosen) {
                return [
                    'status' => 404,
                    'error'  => 'Data dosen tidak ditemukan.',
                ];
            }

            if ($dosen->bimbinganAktif()->exists()) {
                return [
                    'status' => 422,
                    'error'  => 'Tidak dapat menghapus dosen yang masih memiliki bimbingan aktif.',
                ];
            }

            $nama = $dosen->user->nama;
            $dosen->user->revokeAllTokensAndDevices();
            $dosen->user->delete();

            return [
                'status' => 200,
                'nama'   => $nama,
            ];
        });
    }
}