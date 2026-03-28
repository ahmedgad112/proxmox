<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\VirtualMachine;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * User dashboard: QEMU VMs from local DB (synced from Proxmox) + aggregate stats.
     */
    public function index(): View
    {
        $stats = [
            'active_vms' => 0,
            'total_ram_gb' => 0.0,
            'storage_used_gb' => 0.0,
        ];
        $instances = [];
        $syncPendingMessage = null;
        $userId = Auth::id();

        if (VirtualMachine::query()->doesntExist()) {
            $syncPendingMessage = 'جاري مزامنة البيانات، يرجى الانتظار قليلًا. إذا استمرت المشكلة، أبلغ المسؤول لتشغيل المزامنة.';

            return view('user.dashboard', [
                'stats' => $stats,
                'instances' => $instances,
                'apiError' => null,
                'syncPendingMessage' => $syncPendingMessage,
            ]);
        }

        $vms = VirtualMachine::query()
            ->where('user_id', $userId)
            ->where('type', 'qemu')
            ->orderBy('vmid')
            ->get();

        foreach ($vms as $vm) {
            $maxmem = (float) $vm->ram;
            $diskBytes = (float) $vm->disk;

            $cpuPct = (int) ($vm->cpu_usage_pct ?? 0);
            $ramPct = (int) ($vm->ram_usage_pct ?? 0);

            $status = strtolower((string) $vm->status);

            $instances[] = [
                'vmid' => $vm->vmid,
                'name' => $vm->name !== '' ? $vm->name : 'vm-'.$vm->vmid,
                'node' => $vm->node !== '' ? $vm->node : (string) config('services.proxmox.node', 'pve'),
                'status' => $status,
                'cpu' => min(100, max(0, $cpuPct)),
                'ram' => min(100, max(0, $ramPct)),
            ];

            if ($status === 'running') {
                $stats['active_vms']++;
            }
            $stats['total_ram_gb'] += $maxmem / (1024 ** 3);
            $stats['storage_used_gb'] += $diskBytes / (1024 ** 3);
        }

        $stats['total_ram_gb'] = round($stats['total_ram_gb'], 2);
        $stats['storage_used_gb'] = round($stats['storage_used_gb'], 2);

        return view('user.dashboard', [
            'stats' => $stats,
            'instances' => $instances,
            'apiError' => null,
            'syncPendingMessage' => $syncPendingMessage,
        ]);
    }
}
