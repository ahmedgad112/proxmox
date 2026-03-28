<?php

namespace App\Http\Controllers;

use App\Services\ProxmoxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VMController extends Controller
{
    protected array $allowedActions = ['start', 'stop', 'reboot', 'shutdown'];

    public function __construct(
        protected ProxmoxService $proxmox
    ) {}

    /**
     * POST /vm/{vmid}/control/{action} — QEMU power actions on the VM's actual node.
     */
    public function changeStatus(Request $request, int $vmid, string $action): RedirectResponse|JsonResponse
    {
        $action = strtolower($action);

        if (! in_array($action, $this->allowedActions, true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'إجراء غير مسموح.'], 422);
            }

            return back()->with('error', 'إجراء غير مسموح.');
        }

        $validated = $request->validate([
            'node' => ['nullable', 'string', 'max:128', 'regex:/^[a-zA-Z0-9._-]+$/'],
        ]);

        $node = $validated['node'] ?? $this->proxmox->getConfiguredNode();

        $labels = [
            'start' => 'تم التشغيل',
            'stop' => 'تم الإيقاف',
            'reboot' => 'تمت إعادة التشغيل',
            'shutdown' => 'تم إيقاف التشغيل بسلاسة',
        ];
        $successMessage = $labels[$action] ?? 'تم تنفيذ العملية.';

        try {
            $this->proxmox->controlVM($vmid, $action, $node);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $successMessage]);
            }

            return back()->with('success', $successMessage);
        } catch (\Throwable $e) {
            Log::warning('VM control failed', [
                'vmid' => $vmid,
                'action' => $action,
                'node' => $node,
                'error' => $e->getMessage(),
            ]);

            $err = 'فشل تنفيذ العملية: '.$e->getMessage();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $err], 422);
            }

            return back()->with('error', $err);
        }
    }
}
