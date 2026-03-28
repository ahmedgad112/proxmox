<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ProxmoxService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class NodeController extends Controller
{
    public function __construct(
        protected ProxmoxService $proxmox
    ) {}

    /**
     * List cluster nodes with merged /nodes/{node}/status (load, memory, uptime). Cached 60s.
     */
    public function index(): View
    {
        $nodes = [];
        $nodesChart = [
            'labels' => [],
            'datasets' => [],
        ];
        $apiError = null;
        $cacheAgeSeconds = null;

        try {
            /** @var array{nodes: array, nodesChart: array, cached_at: Carbon} $payload */
            $payload = Cache::remember('proxmox_admin_nodes', 60, function () {
                return $this->buildNodesPayload();
            });
            $nodes = $payload['nodes'];
            $nodesChart = $payload['nodesChart'];
            $cachedAt = $payload['cached_at'] ?? now();
            $cacheAgeSeconds = max(0, (int) now()->diffInSeconds($cachedAt));
        } catch (\Throwable $e) {
            Log::warning('Admin nodes Proxmox API failed', ['exception' => $e->getMessage()]);
            $apiError = 'تعذر تحميل العقد: '.$e->getMessage();
        }

        return view('admin.nodes', [
            'nodes' => $nodes,
            'nodesChart' => $nodesChart,
            'apiError' => $apiError,
            'cacheAgeSeconds' => $cacheAgeSeconds,
        ]);
    }

    /**
     * @return array{nodes: array<int, array<string, mixed>>, nodesChart: array<string, mixed>, cached_at: Carbon}
     */
    protected function buildNodesPayload(): array
    {
        $nodes = [];
        $nodesChart = [
            'labels' => [],
            'datasets' => [],
        ];

        $resources = $this->proxmox->getClusterResources('node');
        $palette = [
            ['border' => 'rgba(13, 110, 253, 1)', 'fill' => 'rgba(13, 110, 253, 0.1)'],
            ['border' => 'rgba(25, 135, 84, 1)', 'fill' => 'rgba(25, 135, 84, 0.08)'],
            ['border' => 'rgba(108, 117, 125, 1)', 'fill' => 'rgba(108, 117, 125, 0.08)'],
        ];

        $nodesChart['labels'] = ['الآن'];
        $idx = 0;
        foreach ($resources as $r) {
            $name = (string) ($r['node'] ?? $r['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $maxmem = (float) ($r['maxmem'] ?? 0);
            $mem = (float) ($r['mem'] ?? 0);
            $ramPct = $maxmem > 0 ? (int) round(100 * $mem / $maxmem) : 0;

            $uptimeSec = (int) ($r['uptime'] ?? 0);
            $uptimeHuman = $this->formatUptimeAr($uptimeSec);

            $load = [0.0, 0.0, 0.0];
            $diskHealth = '—';
            try {
                $st = $this->proxmox->getNodeStatus($name);
                if (isset($st['loadavg']) && is_array($st['loadavg'])) {
                    $load = [
                        round((float) ($st['loadavg'][0] ?? 0), 2),
                        round((float) ($st['loadavg'][1] ?? 0), 2),
                        round((float) ($st['loadavg'][2] ?? 0), 2),
                    ];
                }
                $root = $st['rootfs'] ?? null;
                if (is_array($root)) {
                    $total = (float) ($root['total'] ?? 0);
                    $used = (float) ($root['used'] ?? 0);
                    if ($total > 0) {
                        $pct = 100 * $used / $total;
                        $diskHealth = $pct > 90 ? 'تحذير: مساحة منخفضة' : 'سليم';
                    }
                }
            } catch (\Throwable $e) {
                Log::debug('Node status partial failure', ['node' => $name, 'msg' => $e->getMessage()]);
            }

            $cpuFrac = isset($r['cpu']) ? (float) $r['cpu'] : 0.0;
            $load1ForChart = $load[0] > 0 ? $load[0] : ($cpuFrac <= 1.0 ? $cpuFrac * 10 : $cpuFrac);

            $nodes[] = [
                'name' => $name,
                'uptime' => $uptimeHuman,
                'load' => $load,
                'ram_pct' => $ramPct,
                'disk_health' => $diskHealth,
                'status' => (string) ($r['status'] ?? ''),
            ];

            $color = $palette[$idx % count($palette)];
            $nodesChart['datasets'][] = [
                'label' => $name.' (تحميل 1د)',
                'data' => [round($load1ForChart, 2)],
                'borderColor' => $color['border'],
                'backgroundColor' => $color['fill'],
                'fill' => true,
                'tension' => 0.35,
            ];
            $idx++;
        }

        return [
            'nodes' => $nodes,
            'nodesChart' => $nodesChart,
            'cached_at' => now(),
        ];
    }

    /**
     * Arabic-friendly uptime string from seconds.
     */
    protected function formatUptimeAr(int $seconds): string
    {
        if ($seconds <= 0) {
            return '—';
        }
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $mins = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = $days.' يومًا';
        }
        if ($hours > 0) {
            $parts[] = $hours.' ساعة';
        }
        if ($days === 0 && $hours === 0) {
            $parts[] = $mins.' دقيقة';
        }

        return implode(' ', $parts) ?: '—';
    }
}
