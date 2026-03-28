<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\VirtualMachine;
use App\Services\ProxmoxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ProvisioningController extends Controller
{
    public function handleProvisioning(Request $request, ProxmoxService $proxmox): RedirectResponse
    {
        $validated = $request->validate([
            'kind' => 'required|string|in:vm,ct',
            'ram' => 'required|integer|min:1|max:512',
            'cpu' => 'required|integer|min:1|max:64',
            'disk' => 'required|integer|min:10|max:10000',
            'os' => 'required|string|in:ubuntu,debian,windows',
            'storage_type' => 'required|string|in:ssd,hdd,local',
        ]);

        $node = $proxmox->getConfiguredNode();
        $type = $validated['kind'] === 'ct' ? 'lxc' : 'qemu';

        $pools = config('services.proxmox.storage_pools', []);
        $poolKey = $validated['storage_type'];
        $storagePool = $pools[$poolKey] ?? null;
        if ($storagePool === null || $storagePool === '') {
            return redirect()
                ->route('checkout', $request->only(['kind', 'ram', 'cpu', 'disk', 'os', 'storage_type', 'monthly']))
                ->with('error', 'نوع التخزين غير مهيأ في الخادم.');
        }

        $templates = config('services.proxmox.templates.'.($type === 'lxc' ? 'lxc' : 'qemu'), []);
        $sourceId = (int) ($templates[$validated['os']] ?? 0);
        if ($sourceId <= 0) {
            return redirect()
                ->route('checkout', $request->only(['kind', 'ram', 'cpu', 'disk', 'os', 'storage_type', 'monthly']))
                ->with('error', 'قالب نظام التشغيل غير مهيأ (تحقق من إعدادات Proxmox).');
        }

        $ramGb = (int) $validated['ram'];
        $vcpu = (int) $validated['cpu'];
        $diskGb = (int) $validated['disk'];
        $memoryMiB = $ramGb * 1024;

        $userId = (int) $request->user()->id;
        $name = sprintf('u%d-srv-%s', $userId, bin2hex(random_bytes(3)));

        $newId = null;

        try {
            $newId = $proxmox->getClusterNextId();
        } catch (\Throwable $e) {
            Log::error('Provisioning: getClusterNextId failed', ['exception' => $e]);

            return redirect()
                ->route('checkout', $request->only(['kind', 'ram', 'cpu', 'disk', 'os', 'storage_type', 'monthly']))
                ->with('error', 'تعذر الحصول على معرف الجهاز من Proxmox.');
        }

        $diskKey = $type === 'lxc'
            ? (string) config('services.proxmox.provision_disk_lxc', 'rootfs')
            : (string) config('services.proxmox.provision_disk_qemu', 'scsi0');
        $diskSize = $diskGb.'G';

        try {
            try {
                $cloneJson = $proxmox->cloneInstance(
                    $node,
                    $sourceId,
                    $newId,
                    $name,
                    1,
                    $type,
                    $storagePool
                );
            } catch (\Throwable $e) {
                Log::error('Provisioning: clone failed', ['exception' => $e]);
                throw new \RuntimeException('فشل استنساخ القالب: '.$e->getMessage());
            }

            $upid = $proxmox->extractTaskUpid($cloneJson);
            if ($upid !== null) {
                try {
                    $proxmox->waitForTask($node, $upid);
                } catch (\Throwable $e) {
                    Log::error('Provisioning: clone task wait failed', ['exception' => $e]);
                    throw new \RuntimeException('انتهت مهمة الاستنساخ بخطأ أو انتهت المهلة.');
                }
            }

            try {
                if ($type === 'qemu') {
                    $cfgResp = $proxmox->updateInstanceConfig($node, $newId, 'qemu', [
                        'memory' => $memoryMiB,
                        'cores' => $vcpu,
                        'sockets' => 1,
                    ]);
                } else {
                    $cfgResp = $proxmox->updateInstanceConfig($node, $newId, 'lxc', [
                        'memory' => $memoryMiB,
                        'cores' => $vcpu,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('Provisioning: config failed', ['exception' => $e]);
                throw new \RuntimeException('فشل تطبيق إعدادات الذاكرة والمعالج: '.$e->getMessage());
            }
            $this->completeAsyncStep($proxmox, $node, $cfgResp);

            try {
                $resizeResp = $proxmox->resizeInstanceDisk($node, $newId, $type, $diskKey, $diskSize);
            } catch (\Throwable $e) {
                Log::error('Provisioning: resize failed', ['exception' => $e]);
                throw new \RuntimeException('فشل توسيع القرص: '.$e->getMessage());
            }
            $this->completeAsyncStep($proxmox, $node, $resizeResp);

            try {
                $startResp = $proxmox->startInstance($node, $newId, $type);
            } catch (\Throwable $e) {
                Log::error('Provisioning: start failed', ['exception' => $e]);
                throw new \RuntimeException('فشل تشغيل الجهاز: '.$e->getMessage());
            }
            $this->completeAsyncStep($proxmox, $node, $startResp);
        } catch (\Throwable $e) {
            $msg = $e instanceof \RuntimeException ? $e->getMessage() : 'حدث خطأ أثناء التجهيز.';

            return redirect()
                ->route('checkout', $request->only(['kind', 'ram', 'cpu', 'disk', 'os', 'storage_type', 'monthly']))
                ->with('error', $msg);
        }

        $ramBytes = $ramGb * 1024 * 1024 * 1024;
        $diskBytes = $diskGb * 1024 * 1024 * 1024;

        try {
            VirtualMachine::query()->create([
                'user_id' => $userId,
                'vmid' => $newId,
                'name' => $name,
                'node' => $node,
                'status' => 'provisioning',
                'cpu' => $vcpu,
                'ram' => $ramBytes,
                'disk' => $diskBytes,
                'type' => $type,
            ]);
        } catch (\Throwable $e) {
            Log::error('Provisioning: DB record failed', ['exception' => $e]);

            return redirect()
                ->route('user.dashboard')
                ->with('error', 'تم إنشاء الجهاز على Proxmox لكن تعذر حفظ السجل محليًا. راجع المزامنة.');
        }

        Cache::forget('sidebar.resource_counts.'.$userId);

        return redirect()
            ->route('user.dashboard')
            ->with('toast_success', 'جاري تجهيز سيرفرك.. سيظهر في لوحة التحكم خلال لحظات');
    }

    /**
     * @param  array<string, mixed>  $apiResponse
     */
    private function completeAsyncStep(ProxmoxService $proxmox, string $node, array $apiResponse): void
    {
        $upid = $proxmox->extractTaskUpid($apiResponse);
        if ($upid !== null) {
            $proxmox->waitForTask($node, $upid);
        }
    }
}
