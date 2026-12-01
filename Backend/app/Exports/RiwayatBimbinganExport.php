<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class RiwayatBimbinganExport implements WithMultipleSheets
{
    public function __construct(private array $data)
    {
    }

    /**
     * Neutralize spreadsheet formula injection (CSV/Excel CWE-1236) on user-controlled strings.
     */
    public static function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    public function sheets(): array
    {
        return [
            new RiwayatMeetingsSheet($this->data['meetings'] ?? []),
            new RiwayatDocumentsSheet($this->data['documents'] ?? []),
            new RiwayatProgressSheet(
                $this->data['progress_history'] ?? [],
                $this->data['checklist'] ?? []
            ),
        ];
    }
}

class RiwayatMeetingsSheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(private array $meetings)
    {
    }

    public function title(): string
    {
        return 'Meetings';
    }

    public function headings(): array
    {
        return ['Tanggal', 'Waktu Mulai', 'Waktu Selesai', 'Mode', 'Status', 'Catatan'];
    }

    public function array(): array
    {
        return array_map(fn ($m) => [
            RiwayatBimbinganExport::sanitizeCell($m['tanggal']),
            RiwayatBimbinganExport::sanitizeCell($m['waktu_mulai']),
            RiwayatBimbinganExport::sanitizeCell($m['waktu_selesai']),
            RiwayatBimbinganExport::sanitizeCell($m['mode']),
            RiwayatBimbinganExport::sanitizeCell($m['status_konfirmasi']),
            RiwayatBimbinganExport::sanitizeCell($m['catatan']),
        ], $this->meetings);
    }
}

class RiwayatDocumentsSheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(private array $documents)
    {
    }

    public function title(): string
    {
        return 'Documents';
    }

    public function headings(): array
    {
        return ['Judul Dokumen', 'Jenis', 'Versi', 'Status', 'Tanggal Unggah', 'Jumlah Feedback', 'Jumlah Anotasi', 'Catatan Revisi'];
    }

    public function array(): array
    {
        return array_map(fn ($d) => [
            RiwayatBimbinganExport::sanitizeCell($d['judul_dokumen']),
            RiwayatBimbinganExport::sanitizeCell($d['jenis_dokumen']),
            'v' . $d['nomor_versi'],
            RiwayatBimbinganExport::sanitizeCell($d['status_versi']),
            RiwayatBimbinganExport::sanitizeCell($d['uploaded_at']),
            $d['feedback_count'],
            $d['anotasi_count'],
            RiwayatBimbinganExport::sanitizeCell($d['catatan_revisi']),
        ], $this->documents);
    }
}

class RiwayatProgressSheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        private array $progressHistory,
        private array $checklist
    ) {
    }

    public function title(): string
    {
        return 'Progress';
    }

    public function headings(): array
    {
        return ['Tipe', 'Item / Status', 'Persentase / Bobot', 'Selesai / Override', 'Tanggal', 'Catatan'];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->progressHistory as $p) {
            $rows[] = [
                'Progres',
                RiwayatBimbinganExport::sanitizeCell($p['status_progress']),
                $p['persentase'] . '%',
                $p['is_override'] ? 'Override Manual' : 'Otomatis',
                RiwayatBimbinganExport::sanitizeCell($p['updated_at']),
                RiwayatBimbinganExport::sanitizeCell($p['catatan']),
            ];
        }

        foreach ($this->checklist as $c) {
            $rows[] = [
                'Checklist',
                RiwayatBimbinganExport::sanitizeCell($c['nama_item']),
                'Bobot ' . $c['bobot'],
                $c['is_selesai'] ? 'Selesai' : 'Belum',
                RiwayatBimbinganExport::sanitizeCell($c['tanggal_selesai']),
                RiwayatBimbinganExport::sanitizeCell($c['catatan']),
            ];
        }

        return $rows;
    }
}
