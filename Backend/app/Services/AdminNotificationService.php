<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\InformasiTA;
use App\Models\PermohonanBimbingan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminNotificationService
{
    /**
     * Build real-time administrative notifications from live database state,
     * merged with per-session read/dismissed tracking.
     *
     * @return array{items: Collection<int, array<string, mixed>>, unread_count: int, read_count: int}
     */
    public function getNotifications(): array
    {
        $readIds = session('admin_read_notifications', []);
        $dismissedIds = session('admin_dismissed_notifications', []);

        $raw = collect();

        // 1. Permohonan bimbingan menunggu persetujuan
        $pendingPermohonan = PermohonanBimbingan::with(['mahasiswa.user', 'dosen.user'])
            ->where('status', 'menunggu')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        foreach ($pendingPermohonan as $p) {
            $mhsName = $p->mahasiswa?->user?->nama ?? 'Mahasiswa';
            $dsnName = $p->dosen?->user?->nama ?? 'Dosen';
            $raw->push([
                'id'         => 'permohonan-' . $p->permohonan_id,
                'type'       => 'student',
                'title'      => 'Permohonan Menunggu',
                'message'    => "{$mhsName} mengajukan bimbingan ke {$dsnName}.",
                'time'       => $p->created_at?->diffForHumans() ?? 'Baru saja',
                'timestamp'  => $p->created_at?->timestamp ?? 0,
                'url'        => route('admin.monitoring.permohonan', ['status' => 'menunggu']),
            ]);
        }

        // 2. Dosen dengan kuota penuh
        $fullQuotaDosen = Dosen::with('user')
            ->where('kuota_bimbingan', '>', 0)
            ->withCount(['bimbingan as bimbingan_aktif_count' => function ($q) {
                $q->where('status_bimbingan', 'aktif');
            }])
            ->get()
            ->filter(fn ($d) => $d->bimbingan_aktif_count >= $d->kuota_bimbingan)
            ->take(5);

        foreach ($fullQuotaDosen as $d) {
            $dsnName = $d->user?->nama ?? 'Dosen';
            $raw->push([
                'id'         => 'kuota-' . $d->dosen_id,
                'type'       => 'quota',
                'title'      => 'Kuota Dosen Penuh',
                'message'    => "{$dsnName} mencapai {$d->bimbingan_aktif_count}/{$d->kuota_bimbingan} kuota bimbingan aktif.",
                'time'       => $d->updated_at?->diffForHumans() ?? 'Baru saja',
                'timestamp'  => $d->updated_at?->timestamp ?? 0,
                'url'        => route('admin.supervisor-quota.index'),
            ]);
        }

        // 3. Bimbingan berisiko dari snapshot risiko terbaru
        $latestSub = DB::table('risiko_snapshot')
            ->select('bimbingan_id', DB::raw('MAX(snapshot_id) as max_snapshot_id'))
            ->groupBy('bimbingan_id');

        $atRiskSnapshots = DB::table('risiko_snapshot')
            ->joinSub($latestSub, 'latest', fn ($j) => $j->on('risiko_snapshot.snapshot_id', '=', 'latest.max_snapshot_id'))
            ->join('bimbingan', 'risiko_snapshot.bimbingan_id', '=', 'bimbingan.bimbingan_id')
            ->join('mahasiswa', 'bimbingan.mahasiswa_id', '=', 'mahasiswa.mahasiswa_id')
            ->join('users as u_mhs', 'mahasiswa.user_id', '=', 'u_mhs.user_id')
            ->where('bimbingan.status_bimbingan', 'aktif')
            ->where('risiko_snapshot.level', 'berisiko')
            ->orderByDesc('risiko_snapshot.skor')
            ->limit(5)
            ->select([
                'risiko_snapshot.snapshot_id',
                'risiko_snapshot.bimbingan_id',
                'risiko_snapshot.skor',
                'risiko_snapshot.created_at',
                'u_mhs.nama as nama_mahasiswa',
            ])
            ->get();

        foreach ($atRiskSnapshots as $r) {
            $raw->push([
                'id'         => 'risiko-' . $r->snapshot_id,
                'type'       => 'quota',
                'title'      => 'Mahasiswa Berisiko',
                'message'    => "{$r->nama_mahasiswa} memiliki skor risiko {$r->skor}/100.",
                'time'       => $r->created_at ? \Illuminate\Support\Carbon::parse($r->created_at)->diffForHumans() : 'Baru saja',
                'timestamp'  => $r->created_at ? \Illuminate\Support\Carbon::parse($r->created_at)->timestamp : 0,
                'url'        => route('admin.analytics.trend', $r->bimbingan_id),
            ]);
        }

        // 4. Draft Informasi TA yang belum dipublish
        $draftInfos = InformasiTA::where(function ($q) {
                $q->whereNull('published_at')
                  ->orWhere('published_at', '>', now());
            })
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        foreach ($draftInfos as $info) {
            $raw->push([
                'id'         => 'draft-' . $info->info_id,
                'type'       => 'ta',
                'title'      => 'Draft Informasi TA',
                'message'    => "\"{$info->judul}\" masih berstatus draft.",
                'time'       => $info->updated_at?->diffForHumans() ?? 'Baru saja',
                'timestamp'  => $info->updated_at?->timestamp ?? 0,
                'url'        => route('admin.informasi-ta.index', ['status' => 'draft']),
            ]);
        }

        $items = $raw
            ->reject(fn (array $item) => in_array($item['id'], $dismissedIds, true))
            ->sortByDesc('timestamp')
            ->values()
            ->map(function (array $item) use ($readIds) {
                $item['read'] = in_array($item['id'], $readIds, true);
                return $item;
            });

        $unreadCount = $items->where('read', false)->count();
        $readCount = $items->count() - $unreadCount;

        return [
            'items'        => $items,
            'unread_count' => $unreadCount,
            'read_count'   => $readCount,
        ];
    }

    public function markAsRead(string $id): void
    {
        $readIds = session('admin_read_notifications', []);
        if (! in_array($id, $readIds, true)) {
            $readIds[] = $id;
            session(['admin_read_notifications' => $readIds]);
        }
    }

    public function markAllAsRead(): void
    {
        $allIds = $this->getNotifications()['items']->pluck('id')->all();
        $readIds = array_values(array_unique(array_merge(session('admin_read_notifications', []), $allIds)));
        session(['admin_read_notifications' => $readIds]);
    }

    public function dismiss(string $id): void
    {
        $dismissedIds = session('admin_dismissed_notifications', []);
        if (! in_array($id, $dismissedIds, true)) {
            $dismissedIds[] = $id;
            session(['admin_dismissed_notifications' => $dismissedIds]);
        }
    }

    public function clearAll(): void
    {
        $allIds = $this->getNotifications()['items']->pluck('id')->all();
        $dismissedIds = array_values(array_unique(array_merge(session('admin_dismissed_notifications', []), $allIds)));
        session(['admin_dismissed_notifications' => $dismissedIds]);
    }
}
