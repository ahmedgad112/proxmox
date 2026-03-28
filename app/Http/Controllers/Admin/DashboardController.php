<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ProxmoxService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function __construct(
        protected ProxmoxService $proxmox
    ) {}

    /**
     * Admin overview: primary node CPU/RAM + Ceph health + chart datasets (cached 60s).
     */
    public function index(): View
    {
        $cluster = [
            'cpu_pct' => 0,
            'ram_pct' => 0,
            'ceph_health' => '—',
            'ceph_subtitle' => '',
        ];
        $cephChart = [
            'labels' => [],
            'data' => [],
            'colors' => [],
        ];
        $activities = [];
        $apiError = null;
        $cacheAgeSeconds = null;

        try {
            /** @var array{cluster: array, cephChart: array, cached_at: Carbon} $payload */
            $payload = Cache::remember('proxmox_admin_dashboard', 60, function () {
                return $this->buildAdminDashboardPayload();
            });
            $cluster = $payload['cluster'];
            $cephChart = $payload['cephChart'];
            $cachedAt = $payload['cached_at'] ?? now();
            $cacheAgeSeconds = max(0, (int) now()->diffInSeconds($cachedAt));
        } catch (\Throwable $e) {
            Log::warning('Admin dashboard Proxmox API failed', ['exception' => $e->getMessage()]);
            $apiError = 'تعذر تحميل بيانات العنقود: '.$e->getMessage();
        }

        return view('admin.dashboard', [
            'cluster' => $cluster,
            'activities' => $activities,
            'cephChart' => $cephChart,
            'apiError' => $apiError,
            'cacheAgeSeconds' => $cacheAgeSeconds,
        ]);
    }

    /**
     * @return array{cluster: array<string, mixed>, cephChart: array<string, array<int, mixed>>, cached_at: Carbon}
     */
    protected function buildAdminDashboardPayload(): array
    {
        $cluster = [
            'cpu_pct' => 0,
            'ram_pct' => 0,
            'ceph_health' => '—',
            'ceph_subtitle' => '',
        ];
        $cephChart = [
            'labels' => [],
            'data' => [],
            'colors' => [],
        ];

        $status = $this->proxmox->getNodeStatus();
        $cpuFrac = null;
        if (isset($status['cpu'])) {
            $cpuFrac = (float) $status['cpu'];
        } elseif (isset($status['cpuinfo']['cpus'])) {
            $cpuFrac = null;
        }
        if ($cpuFrac !== null && $cpuFrac >= 0 && $cpuFrac <= 1.0) {
            $cluster['cpu_pct'] = (int) round($cpuFrac * 100);
        } elseif (isset($status['loadavg']) && is_array($status['loadavg']) && isset($status['cpuinfo']['cpus'])) {
            $cpus = max(1, (int) ($status['cpuinfo']['cpus'] ?? 1));
            $load1 = (float) ($status['loadavg'][0] ?? 0);
            $cluster['cpu_pct'] = (int) min(100, round(100 * $load1 / $cpus));
        }

        $memTotal = (float) ($status['memory']['total'] ?? 0);
        $memUsed = (float) ($status['memory']['used'] ?? 0);
        if ($memTotal > 0) {
            $cluster['ram_pct'] = (int) round(100 * $memUsed / $memTotal);
        }

        $ceph = $this->proxmox->getCephStatus();
        $health = $ceph['health'] ?? null;
        if (is_string($health)) {
            $cluster['ceph_health'] = $health;
        } elseif (is_array($health)) {
            $cluster['ceph_health'] = (string) ($health['status'] ?? 'UNKNOWN');
            if (isset($health['summary']) && is_string($health['summary'])) {
                $cluster['ceph_subtitle'] = $health['summary'];
            }
        }

        $osds = $this->proxmox->getCephOsds();
        $osdUp = 0;
        $osdDown = 0;
        foreach ($osds as $o) {
            $in = $o['in'] ?? null;
            $up = $o['up'] ?? null;
            if ($in === 1 && $up === 1) {
                $osdUp++;
            } else {
                $osdDown++;
            }
        }

        $pools = $this->proxmox->getCephPools();
        $cephChart['labels'] = ['OSDs up', 'OSDs down'];
        $cephChart['data'] = [$osdUp, $osdDown];
        $cephChart['colors'] = [
            'rgba(25, 135, 84, 0.65)',
            'rgba(220, 53, 69, 0.65)',
        ];

        foreach ($pools as $p) {
            $name = (string) ($p['pool_name'] ?? $p['name'] ?? 'pool');
            $bytes = (float) ($p['bytes_used'] ?? $p['used'] ?? 0);
            $cephChart['labels'][] = 'Pool: '.$name;
            $cephChart['data'][] = round($bytes / (1024 ** 3), 3);
            $cephChart['colors'][] = 'rgba(13, 110, 253, 0.55)';
        }

        return [
            'cluster' => $cluster,
            'cephChart' => $cephChart,
            'cached_at' => now(),
        ];
    }
}
