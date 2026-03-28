<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ProxmoxService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CephController extends Controller
{
    public function __construct(
        protected ProxmoxService $proxmox
    ) {}

    /**
     * Ceph OSD list, pools, health badge, doughnut chart data. Cached 60s.
     */
    public function index(): View
    {
        $osds = [];
        $pools = [];
        $healthLabel = '—';
        $poolChart = ['labels' => [], 'data' => [], 'colors' => []];
        $apiError = null;
        $cacheAgeSeconds = null;

        try {
            /** @var array{osds: array, pools: array, healthLabel: string, poolChart: array, cached_at: Carbon} $payload */
            $payload = Cache::remember('proxmox_admin_ceph', 60, function () {
                return $this->buildCephPayload();
            });
            $osds = $payload['osds'];
            $pools = $payload['pools'];
            $healthLabel = $payload['healthLabel'];
            $poolChart = $payload['poolChart'];
            $cachedAt = $payload['cached_at'] ?? now();
            $cacheAgeSeconds = max(0, (int) now()->diffInSeconds($cachedAt));
        } catch (\Throwable $e) {
            Log::warning('Admin Ceph Proxmox API failed', ['exception' => $e->getMessage()]);
            $apiError = 'تعذر تحميل بيانات Ceph: '.$e->getMessage();
        }

        return view('admin.ceph', [
            'osds' => $osds,
            'pools' => $pools,
            'healthLabel' => $healthLabel,
            'poolChart' => $poolChart,
            'apiError' => $apiError,
            'cacheAgeSeconds' => $cacheAgeSeconds,
        ]);
    }

    /**
     * @return array{osds: array<int, array<string, mixed>>, pools: array<int, array<string, mixed>>, healthLabel: string, poolChart: array<string, array<int, mixed>>, cached_at: Carbon}
     */
    protected function buildCephPayload(): array
    {
        $osds = [];
        $pools = [];
        $healthLabel = '—';
        $poolChart = ['labels' => [], 'data' => [], 'colors' => []];

        $status = $this->proxmox->getCephStatus();
        $h = $status['health'] ?? [];
        if (is_array($h)) {
            $healthLabel = (string) ($h['status'] ?? 'UNKNOWN');
        } elseif (is_string($h)) {
            $healthLabel = $h;
        }

        $rawOsds = $this->proxmox->getCephOsds();
        foreach ($rawOsds as $o) {
            $host = (string) ($o['host'] ?? $o['name'] ?? '—');
            $in = (int) ($o['in'] ?? 0);
            $up = (int) ($o['up'] ?? 0);
            $state = ($in === 1 && $up === 1) ? 'up' : 'down';

            $osds[] = [
                'id' => (int) ($o['osd'] ?? $o['osdid'] ?? 0),
                'host' => $host,
                'state' => $state,
            ];
        }

        $rawPools = $this->proxmox->getCephPools();
        foreach ($rawPools as $p) {
            $name = (string) ($p['pool_name'] ?? $p['name'] ?? '');
            $pg = (int) ($p['pg_num'] ?? $p['pg_num_final'] ?? 0);
            $size = (int) ($p['size'] ?? $p['min_size'] ?? 0);

            $pools[] = [
                'name' => $name,
                'replication' => $size > 0 ? $size : '—',
                'pg' => $pg,
                'bytes_used' => (float) ($p['bytes_used'] ?? $p['used'] ?? 0),
            ];
        }

        $chartColors = [
            'rgba(13, 110, 253, 0.75)',
            'rgba(25, 135, 84, 0.7)',
            'rgba(255, 193, 7, 0.75)',
            'rgba(108, 117, 125, 0.5)',
            'rgba(220, 53, 69, 0.55)',
            'rgba(111, 66, 193, 0.6)',
        ];
        $ci = 0;
        foreach ($pools as $p) {
            if ($p['bytes_used'] <= 0) {
                continue;
            }
            $poolChart['labels'][] = $p['name'];
            $poolChart['data'][] = round($p['bytes_used'] / (1024 ** 3), 3);
            $poolChart['colors'][] = $chartColors[$ci % count($chartColors)];
            $ci++;
        }

        return [
            'osds' => $osds,
            'pools' => $pools,
            'healthLabel' => $healthLabel,
            'poolChart' => $poolChart,
            'cached_at' => now(),
        ];
    }
}
