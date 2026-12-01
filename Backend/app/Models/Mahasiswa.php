<?php
// app/Models/Mahasiswa.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Mahasiswa extends Model
{
    use HasFactory;

    protected $table = 'mahasiswa';
    protected $primaryKey = 'mahasiswa_id';

    protected $fillable = [
        'user_id',
        'nim',
        'prodi',
        'angkatan',
        'topik_ta',
        'judul_ta',
    ];

    protected $casts = [
        'angkatan'   => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ==================== RELASI ====================

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function permohonanBimbingan()
    {
        return $this->hasMany(PermohonanBimbingan::class, 'mahasiswa_id', 'mahasiswa_id');
    }

    public function bimbingan()
    {
        return $this->hasMany(Bimbingan::class, 'mahasiswa_id', 'mahasiswa_id');
    }

    public function bimbinganAktif()
    {
        return $this->hasOne(Bimbingan::class, 'mahasiswa_id', 'mahasiswa_id')
                    ->where('status_bimbingan', 'aktif');
    }

    public function permohonanAktif()
    {
        return $this->hasOne(PermohonanBimbingan::class, 'mahasiswa_id', 'mahasiswa_id')
                    ->where('status', 'menunggu');
    }

    /**
     * Atomically delete a student account while holding a row lock if no active supervision exists.
     *
     * @return array{status: int, error?: string, nama?: string}
     */
    public static function destroyLocked(int $mahasiswaId): array
    {
        return DB::transaction(function () use ($mahasiswaId) {
            $mahasiswa = self::with('user')
                ->where('mahasiswa_id', $mahasiswaId)
                ->lockForUpdate()
                ->first();

            if (!$mahasiswa) {
                return [
                    'status' => 404,
                    'error'  => 'Data mahasiswa tidak ditemukan.',
                ];
            }

            if ($mahasiswa->bimbinganAktif()->exists()) {
                return [
                    'status' => 422,
                    'error'  => 'Tidak dapat menghapus mahasiswa yang memiliki bimbingan aktif.',
                ];
            }

            $nama = $mahasiswa->user->nama;
            $mahasiswa->user->revokeAllTokensAndDevices();
            $mahasiswa->user->delete();

            return [
                'status' => 200,
                'nama'   => $nama,
            ];
        });
    }
}