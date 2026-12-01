<?php
// app/Models/VersiDokumen.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VersiDokumen extends Model
{
    use HasFactory;

    protected $table = 'versi_dokumen';
    protected $primaryKey = 'versi_id';

    protected $fillable = [
        'dokumen_id',
        'uploader_user_id',
        'nomor_versi',
        'file_url_or_path',
        'catatan_revisi',
        'uploaded_at',
        'status_versi',
        'jumlah_anotasi_terbuka',
    ];

    protected $casts = [
        'nomor_versi'            => 'integer',
        'jumlah_anotasi_terbuka' => 'integer',
        'uploaded_at'            => 'datetime',
        'created_at'             => 'datetime',
        'updated_at'             => 'datetime',
    ];

    public function fileName(): string
    {
        return basename((string) ($this->file_url_or_path ?? ''));
    }

    public function fileExtension(): string
    {
        return strtolower(pathinfo($this->fileName(), PATHINFO_EXTENSION));
    }

    public function isPdf(): bool
    {
        return $this->fileExtension() === 'pdf';
    }

    // ==================== RELASI ====================

    public function dokumen()
    {
        return $this->belongsTo(DokumenTA::class, 'dokumen_id', 'dokumen_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploader_user_id', 'user_id');
    }

    public function feedbackDokumen()
    {
        return $this->hasMany(FeedbackDokumen::class, 'versi_id', 'versi_id');
    }

    public function anotasiDokumen()
    {
        return $this->hasMany(AnotasiDokumen::class, 'versi_id', 'versi_id');
    }
}