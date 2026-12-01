<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class RisikoKonfigurasi extends Model
{
    use HasFactory;

    private const THRESHOLD_SCHEMAS = [
        'hari_sejak_bimbingan_terakhir' => [
            'keys' => ['perlu_perhatian' => 'int', 'berisiko' => 'int'],
            'min'  => 1,
        ],
        'hari_sejak_versi_terakhir' => [
            'keys' => ['perlu_perhatian' => 'int', 'berisiko' => 'int'],
            'min'  => 1,
        ],
        'progres_stagnan' => [
            'keys' => ['perlu_perhatian' => 'int', 'berisiko' => 'int'],
            'min'  => 1,
        ],
        'anotasi_terbuka_lama' => [
            'keys' => ['ambang_hari' => 'int', 'perlu_perhatian' => 'int', 'berisiko' => 'int'],
            'min'  => 1,
        ],
        'checklist_terlambat' => [
            'keys' => ['ambang_item' => 'int', 'perlu_perhatian' => 'int', 'berisiko' => 'int'],
            'min'  => 1,
        ],
        'waktu_terpakai_periode' => [
            'keys' => ['perlu_perhatian' => 'float', 'berisiko' => 'float'],
            'min'  => 0.0,
        ],
        'ambang_hari_idle_nudge' => [
            'keys' => ['hari' => 'int'],
            'min'  => 1,
        ],
    ];

    protected $table = 'risiko_konfigurasi';
    protected $primaryKey = 'konfigurasi_id';

    protected $fillable = [
        'nama_sinyal',
        'deskripsi',
        'bobot',
        'ambang_batas',
        'is_active',
    ];

    protected $casts = [
        'bobot'        => 'float',
        'ambang_batas' => 'array',
        'is_active'    => 'boolean',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
    ];

    /**
     * Scope for active signals only.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for scoring signals (bobot > 0).
     */
    public function scopeScoring(Builder $query): Builder
    {
        return $query->where('bobot', '>', 0);
    }

    /**
     * Retrieve active scoring signals with renormalized weights summing to 1.0 (T-21, F-ANL-01).
     *
     * @param array<string> $excludedSignalNames Optional signal names to exclude (e.g. when TA period is null)
     * @return Collection<int, self>
     */
    public static function getActiveWithRenormalizedWeights(array $excludedSignalNames = []): Collection
    {
        $signals = self::active()
            ->scoring()
            ->when(!empty($excludedSignalNames), function (Builder $query) use ($excludedSignalNames) {
                $query->whereNotIn('nama_sinyal', $excludedSignalNames);
            })
            ->get();

        $totalWeight = $signals->sum('bobot');

        if ($totalWeight > 0) {
            foreach ($signals as $signal) {
                // Attach dynamic normalized weight
                $signal->bobot_ternormalisasi = round($signal->bobot / $totalWeight, 4);
            }
        } elseif ($signals->isNotEmpty()) {
            $equalShare = round(1.0 / $signals->count(), 4);
            foreach ($signals as $signal) {
                $signal->bobot_ternormalisasi = $equalShare;
            }
        }

        return $signals;
    }

    /**
     * Validate and normalize ambang_batas values against the signal's schema.
     *
     * @param array<mixed> $thresholds
     * @return array<string, int|float>
     * @throws ValidationException
     */
    public static function validateAndNormalizeThresholds(string $namaSinyal, array $thresholds): array
    {
        $schema = self::THRESHOLD_SCHEMAS[$namaSinyal] ?? null;

        if ($schema === null) {
            return self::validateGenericThresholds($thresholds);
        }

        $expectedKeys = array_keys($schema['keys']);
        $actualKeys = array_keys($thresholds);

        if (array_diff($expectedKeys, $actualKeys) !== [] || array_diff($actualKeys, $expectedKeys) !== []) {
            throw ValidationException::withMessages([
                'ambang_batas' => ['Struktur ambang_batas untuk sinyal ' . $namaSinyal . ' harus tepat memiliki kunci: ' . implode(', ', $expectedKeys) . '.'],
            ]);
        }

        $normalized = [];

        foreach ($schema['keys'] as $key => $type) {
            $raw = $thresholds[$key];
            if (!is_scalar($raw) || is_bool($raw) || !is_numeric($raw)) {
                throw ValidationException::withMessages([
                    "ambang_batas.{$key}" => ["Nilai ambang batas {$key} harus berupa angka valid."],
                ]);
            }

            if ($type === 'int') {
                if (filter_var($raw, FILTER_VALIDATE_INT) === false) {
                    throw ValidationException::withMessages([
                        "ambang_batas.{$key}" => ["Nilai ambang batas {$key} harus berupa bilangan bulat."],
                    ]);
                }
                $parsed = (int) $raw;
                if ($parsed < $schema['min']) {
                    throw ValidationException::withMessages([
                        "ambang_batas.{$key}" => ["Nilai ambang batas {$key} minimal {$schema['min']}."],
                    ]);
                }
                $normalized[$key] = $parsed;
            } else {
                $parsed = (float) $raw;
                if (!is_finite($parsed) || $parsed <= 0.0 || ($key === 'perlu_perhatian' && $parsed >= 1.0) || $parsed > 1.0) {
                    throw ValidationException::withMessages([
                        "ambang_batas.{$key}" => ["Nilai rasio {$key} harus di antara 0 dan 1."],
                    ]);
                }
                $normalized[$key] = $parsed;
            }
        }

        if (isset($normalized['perlu_perhatian'], $normalized['berisiko'])
            && $normalized['berisiko'] <= $normalized['perlu_perhatian']) {
            throw ValidationException::withMessages([
                'ambang_batas.berisiko' => ['Ambang batas berisiko harus lebih besar daripada perlu_perhatian.'],
            ]);
        }

        return $normalized;
    }

    /**
     * Fallback validation for custom/unregistered signal names.
     *
     * @param array<mixed> $thresholds
     * @return array<string, int|float>
     */
    private static function validateGenericThresholds(array $thresholds): array
    {
        if ($thresholds === []) {
            throw ValidationException::withMessages([
                'ambang_batas' => ['Ambang batas tidak boleh kosong.'],
            ]);
        }

        $normalized = [];
        foreach ($thresholds as $key => $raw) {
            if (!is_string($key) || !is_scalar($raw) || is_bool($raw) || !is_numeric($raw)) {
                throw ValidationException::withMessages([
                    'ambang_batas' => ['Semua nilai ambang batas harus berupa angka valid.'],
                ]);
            }
            $parsed = (float) $raw;
            if (!is_finite($parsed) || $parsed <= 0) {
                throw ValidationException::withMessages([
                    "ambang_batas.{$key}" => ["Nilai ambang batas {$key} harus lebih besar dari 0."],
                ]);
            }
            $normalized[$key] = filter_var($raw, FILTER_VALIDATE_INT) !== false ? (int) $raw : $parsed;
        }

        if (isset($normalized['perlu_perhatian'], $normalized['berisiko'])
            && $normalized['berisiko'] <= $normalized['perlu_perhatian']) {
            throw ValidationException::withMessages([
                'ambang_batas.berisiko' => ['Ambang batas berisiko harus lebih besar daripada perlu_perhatian.'],
            ]);
        }

        return $normalized;
    }
}
