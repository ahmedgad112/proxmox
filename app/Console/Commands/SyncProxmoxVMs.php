<?php

namespace App\Console\Commands;

use App\Models\VirtualMachine;
use App\Services\ProxmoxService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncProxmoxVMs extends Command
{
    protected $signature = 'proxmox:sync-vms';

    protected $description = 'Synchronize QEMU/LXC resources from Proxmox cluster/resources into virtual_machines';

    public function handle(ProxmoxService $proxmox): int
    {
        try {
            DB::transaction(function () use ($proxmox) {
                $resources = $proxmox->syncAllResources();
                $seenVmids = [];

                foreach ($resources as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $type = isset($row['type']) ? (string) $row['type'] : '';
                    if (! in_array($type, ['qemu', 'lxc'], true)) {
                        continue;
                    }

                    if (! isset($row['vmid'])) {
                        continue;
                    }

                    $vmid = (int) $row['vmid'];
                    $seenVmids[] = $vmid;

                    $statusRaw = isset($row['status']) ? (string) $row['status'] : '';
                    $status = $statusRaw === 'running' ? 'running' : 'stopped';

                    $maxmem = (float) ($row['maxmem'] ?? 0);
                    $mem = (float) ($row['mem'] ?? 0);
                    $ramUsagePct = $maxmem > 0 ? (int) round(100 * $mem / $maxmem) : 0;

                    $cpuRaw = isset($row['cpu']) ? (float) $row['cpu'] : 0.0;
                    $cpuUsagePct = $cpuRaw <= 1.0
                        ? (int) round($cpuRaw * 100)
                        : min(100, (int) round($cpuRaw));

                    $payload = [
                        'name' => (string) ($row['name'] ?? ''),
                        'node' => (string) ($row['node'] ?? ''),
                        'status' => $status,
                        'cpu' => (int) ($row['maxcpu'] ?? 0),
                        'cpu_usage_pct' => $cpuUsagePct,
                        'ram' => (int) ($row['maxmem'] ?? 0),
                        'ram_usage_pct' => $ramUsagePct,
                        'disk' => (int) ($row['maxdisk'] ?? 0),
                        'type' => $type,
                    ];

                    $vm = VirtualMachine::withTrashed()->updateOrCreate(
                        ['vmid' => $vmid],
                        $payload
                    );

                    if ($vm->trashed()) {
                        $vm->restore();
                    }
                }

                $seenVmids = array_values(array_unique($seenVmids));

                if ($seenVmids === []) {
                    VirtualMachine::query()->chunkById(100, function ($vms): void {
                        foreach ($vms as $vm) {
                            if ($vm instanceof VirtualMachine) {
                                $vm->delete();
                            }
                        }
                    });

                    return;
                }

                VirtualMachine::query()
                    ->whereNotIn('vmid', $seenVmids)
                    ->chunkById(100, function ($vms): void {
                        foreach ($vms as $vm) {
                            if ($vm instanceof VirtualMachine) {
                                $vm->delete();
                            }
                        }
                    });
            });
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Proxmox VMs synchronized successfully.');

        return self::SUCCESS;
    }
}
