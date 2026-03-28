<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Storage;
use App\Models\VirtualMachine;
use App\Models\WebHosting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;

class UserResourcesController extends Controller
{
    /**
     * QEMU VMs for the authenticated user (database only).
     */
    public function instances(): View
    {
        $vms = VirtualMachine::query()
            ->where('user_id', Auth::id())
            ->where('type', 'qemu')
            ->orderBy('vmid')
            ->get();

        $instances = $vms->map(fn (VirtualMachine $vm) => $this->transformVm($vm));
        $nodeOptions = $vms->pluck('node')->filter()->unique()->sort()->values()->all();

        return view('user.instances', [
            'instances' => $instances,
            'nodeOptions' => $nodeOptions,
        ]);
    }

    /**
     * LXC containers for the authenticated user (database only).
     */
    public function containers(): View
    {
        $cts = VirtualMachine::query()
            ->where('user_id', Auth::id())
            ->where('type', 'lxc')
            ->orderBy('vmid')
            ->get();

        $containers = $cts->map(fn (VirtualMachine $vm) => $this->transformVm($vm));

        return view('user.containers', [
            'containers' => $containers,
        ]);
    }

    public function storage(): View
    {
        $rows = Storage::query()
            ->where('user_id', Auth::id())
            ->orderBy('storage_name')
            ->get()
            ->map(function (Storage $s): array {
                $totalGb = max(0, (int) $s->size_gb);
                $usedGb = $s->used_gb;
                $hasUsage = $usedGb !== null;
                $usedVal = $hasUsage ? max(0, (int) $usedGb) : null;
                $pct = ($hasUsage && $totalGb > 0)
                    ? min(100, (int) round(100 * ($usedVal ?? 0) / $totalGb))
                    : null;

                return [
                    'label' => $s->storage_name,
                    'type' => $this->formatStorageTypeLabel((string) $s->type),
                    'used_gb' => $usedVal,
                    'total_gb' => $totalGb,
                    'usage_pct' => $pct,
                    'has_usage' => $hasUsage,
                ];
            });

        return view('user.storage', ['storages' => $rows]);
    }

    public function hostings(): View
    {
        $hostings = WebHosting::query()
            ->where('user_id', Auth::id())
            ->orderBy('domain_name')
            ->get()
            ->map(fn (WebHosting $h): array => [
                'domain' => $h->domain_name,
                'type' => $h->type,
                'type_label' => $this->hostingTypeLabel($h->type),
                'status' => strtolower((string) $h->status),
            ]);

        return view('user.hostings', ['hostings' => $hostings]);
    }

    /**
     * @return array<string, int|string|float|bool>
     */
    private function transformVm(VirtualMachine $vm): array
    {
        $status = strtolower((string) $vm->status);

        return [
            'vmid' => $vm->vmid,
            'name' => $vm->name !== '' ? $vm->name : 'vm-'.$vm->vmid,
            'node' => $vm->node !== '' ? $vm->node : (string) config('services.proxmox.node', 'pve'),
            'status' => $status,
            'cpu_cores' => (int) $vm->cpu,
            'cpu_pct' => min(100, max(0, (int) ($vm->cpu_usage_pct ?? 0))),
            'ram_pct' => min(100, max(0, (int) ($vm->ram_usage_pct ?? 0))),
            'ram_label' => Number::fileSize((float) $vm->ram, 2),
            'disk_label' => Number::fileSize((float) $vm->disk, 2),
        ];
    }

    private function formatStorageTypeLabel(string $type): string
    {
        $t = strtolower($type);

        if (str_contains($t, 'ceph')) {
            return str_contains($t, 'fs') || str_contains($t, 'cephfs') ? 'CephFS' : 'Ceph';
        }

        if (str_contains($t, 'local') || str_contains($t, 'محلي') || str_contains($t, 'dir')) {
            return 'محلي';
        }

        return $type;
    }

    private function hostingTypeLabel(string $type): string
    {
        return match ($type) {
            'php' => 'PHP',
            'nodejs' => 'Node.js',
            'static' => 'ثابت (Static)',
            'wordpress' => 'PHP (WordPress)',
            default => $type,
        };
    }
}
