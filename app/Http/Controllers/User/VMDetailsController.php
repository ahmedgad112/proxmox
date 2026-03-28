<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\ProxmoxService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class VMDetailsController extends Controller
{
    public function __construct(
        protected ProxmoxService $proxmox
    ) {}

    /**
     * VM detail page: config + live status + guest agent network (if any).
     */
    public function show(string $node, int $vmid): View
    {
        $node = $this->normalizeNode($node);

        $config = [];
        $status = [];
        $apiError = null;

        try {
            $config = $this->proxmox->getVMConfig($vmid, $node);
        } catch (\Throwable $e) {
            Log::warning('VM config fetch failed', ['vmid' => $vmid, 'node' => $node, 'error' => $e->getMessage()]);
            $apiError = 'تعذر تحميل إعدادات الجهاز: '.$e->getMessage();
        }

        try {
            $status = $this->proxmox->getVMStatusDetails($vmid, $node);
        } catch (\Throwable $e) {
            // متوقف أو غير متاح
            $status = ['status' => 'stopped', 'qmpstatus' => 'stopped'];
        }

        $hardware = $this->buildHardwarePresentation($config);
        $metrics = $this->computeMetrics($status);
        $networkIps = $this->extractAgentIps(
            $this->proxmox->getVMAgentNetworkInterfaces($vmid, $node)
        );

        $vmName = (string) ($status['name'] ?? $config['name'] ?? 'VM-'.$vmid);
        $vmStatus = strtolower((string) ($status['status'] ?? ($status['qmpstatus'] ?? 'unknown')));
        $isRunning = ($vmStatus === 'running');

        return view('user.vm-details', [
            'node' => $node,
            'vmid' => $vmid,
            'vmName' => $vmName,
            'vmStatus' => $vmStatus,
            'isRunning' => $isRunning,
            'config' => $config,
            'statusRaw' => $status,
            'hardware' => $hardware,
            'metrics' => $metrics,
            'networkIps' => $networkIps,
            'apiError' => $apiError,
            'metricsUrl' => route('vm.metrics', ['node' => $node, 'vmid' => $vmid]),
        ]);
    }

    /**
     * JSON for Chart.js polling (CPU/RAM/disk percentages).
     */
    public function metrics(string $node, int $vmid): JsonResponse
    {
        $node = $this->normalizeNode($node);

        try {
            $status = $this->proxmox->getVMStatusDetails($vmid, $node);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'status' => 'stopped',
                'cpu_percent' => 0,
                'ram_percent' => 0,
                'disk_percent' => 0,
                'message' => $e->getMessage(),
            ], 200);
        }

        $m = $this->computeMetrics($status);

        return response()->json([
            'ok' => true,
            'status' => strtolower((string) ($status['status'] ?? 'unknown')),
            'cpu_percent' => $m['cpu_percent'],
            'ram_percent' => $m['ram_percent'],
            'disk_percent' => $m['disk_percent'],
            'mem_formatted' => $m['mem_formatted'],
            'maxmem_formatted' => $m['maxmem_formatted'],
            'disk_formatted' => $m['disk_formatted'],
            'maxdisk_formatted' => $m['maxdisk_formatted'],
        ]);
    }

    protected function normalizeNode(string $node): string
    {
        return $node;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function buildHardwarePresentation(array $config): array
    {
        $memoryMb = isset($config['memory']) ? (int) $config['memory'] : null;

        $sockets = isset($config['sockets']) ? max(1, (int) $config['sockets']) : 1;
        $coresPerSocket = isset($config['cores']) ? (int) $config['cores'] : null;
        $totalCores = $coresPerSocket !== null ? $sockets * $coresPerSocket : null;

        $ostype = (string) ($config['ostype'] ?? '—');

        $netKey = null;
        $netRaw = null;
        foreach ($config as $k => $v) {
            if (is_string($k) && preg_match('/^net\d+$/', $k) && is_string($v)) {
                $netKey = $k;
                $netRaw = $v;
                break;
            }
        }

        $mac = '—';
        $bridge = '—';
        if ($netRaw !== null) {
            if (preg_match('/([0-9A-Fa-f]{2}(?::[0-9A-Fa-f]{2}){5})/', $netRaw, $m)) {
                $mac = $m[1];
            }
            if (preg_match('/bridge=([^,\s]+)/', $netRaw, $m)) {
                $bridge = $m[1];
            }
        }

        return [
            'cores' => $totalCores ?? '—',
            'memory_formatted' => $memoryMb !== null ? $this->formatMegabytes($memoryMb) : '—',
            'ostype' => $ostype !== '' ? $ostype : '—',
            'mac' => $mac,
            'bridge' => $bridge,
            'net_interface' => $netKey ?? '—',
        ];
    }

    /**
     * @param  array<string, mixed>  $status
     * @return array<string, mixed>
     */
    protected function computeMetrics(array $status): array
    {
        $cpuRaw = isset($status['cpu']) ? (float) $status['cpu'] : 0.0;
        $cpuPercent = $cpuRaw <= 1.0 ? (int) round($cpuRaw * 100) : min(100, (int) round($cpuRaw));

        $mem = isset($status['mem']) ? (float) $status['mem'] : 0.0;
        $maxmem = isset($status['maxmem']) ? (float) $status['maxmem'] : 0.0;
        $ramPercent = $maxmem > 0 ? (int) round(100 * $mem / $maxmem) : 0;

        $disk = isset($status['disk']) ? (float) $status['disk'] : 0.0;
        $maxdisk = isset($status['maxdisk']) ? (float) $status['maxdisk'] : 0.0;
        $diskPercent = $maxdisk > 0 ? (int) round(100 * $disk / $maxdisk) : 0;

        return [
            'cpu_percent' => min(100, max(0, $cpuPercent)),
            'ram_percent' => min(100, max(0, $ramPercent)),
            'disk_percent' => min(100, max(0, $diskPercent)),
            'mem_formatted' => $this->formatBytes($mem),
            'maxmem_formatted' => $this->formatBytes($maxmem),
            'disk_formatted' => $this->formatBytes($disk),
            'maxdisk_formatted' => $this->formatBytes($maxdisk),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $agentData
     * @return list<string>
     */
    protected function extractAgentIps(array $agentData): array
    {
        if (isset($agentData['result']) && is_array($agentData['result'])) {
            $agentData = $agentData['result'];
        }

        $ips = [];
        $walk = function ($node) use (&$ips, &$walk): void {
            if (! is_array($node)) {
                return;
            }
            foreach ($node as $k => $v) {
                if ($k === 'ip-addresses' && is_array($v)) {
                    foreach ($v as $entry) {
                        if (is_array($entry) && isset($entry['ip-address'])) {
                            $addr = (string) $entry['ip-address'];
                            if ($addr !== '' && $addr !== '127.0.0.1' && ! str_starts_with($addr, 'fe80:')) {
                                $ips[] = $addr;
                            }
                        }
                    }
                } elseif (is_array($v)) {
                    $walk($v);
                }
            }
        };
        $walk($agentData);

        return array_values(array_unique($ips));
    }

    protected function formatBytes(float $bytes): string
    {
        if ($bytes <= 0) {
            return '0 بايت';
        }
        $units = ['بايت', 'ك.ب', 'م.ب', 'ج.ب', 'ت.ب'];
        $i = 0;
        $v = $bytes;
        while ($v >= 1024 && $i < count($units) - 1) {
            $v /= 1024;
            $i++;
        }

        return number_format($v, $i >= 2 ? 2 : 0).' '.$units[$i];
    }

    protected function formatMegabytes(int $mb): string
    {
        if ($mb >= 1024) {
            return number_format($mb / 1024, 2).' ج.ب';
        }

        return $mb.' م.ب';
    }
}
