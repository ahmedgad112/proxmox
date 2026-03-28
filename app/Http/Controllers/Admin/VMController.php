<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VirtualMachine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

class VMController extends Controller
{
    /**
     * List VMs from the local database (synced from Proxmox).
     */
    public function index(): View
    {
        $syncPendingMessage = null;
        if (VirtualMachine::query()->doesntExist()) {
            $syncPendingMessage = 'جاري مزامنة البيانات، يرجى الانتظار قليلًا. يمكنك استخدام «مزامنة الآن» إذا كنت المسؤول.';

            return view('admin.vms', [
                'allVms' => [],
                'syncPendingMessage' => $syncPendingMessage,
            ]);
        }

        $machines = VirtualMachine::query()
            ->with('user')
            ->orderBy('vmid')
            ->get();

        $allVms = $machines->map(function (VirtualMachine $vm) {
            return [
                'vmid' => $vm->vmid,
                'name' => $vm->name,
                'owner' => $vm->user?->name ?? '—',
                'node' => $vm->node,
                'status' => $vm->status,
                'type' => $vm->type,
            ];
        })->all();

        return view('admin.vms', [
            'allVms' => $allVms,
            'syncPendingMessage' => $syncPendingMessage,
        ]);
    }

    /**
     * Run the Proxmox sync Artisan command (manual trigger from admin UI).
     */
    public function sync(): RedirectResponse
    {
        $exitCode = Artisan::call('proxmox:sync-vms');
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            return back()->with('error', $output !== '' ? $output : 'فشلت مزامنة الأجهزة الافتراضية.');
        }

        $message = 'تمت مزامنة الأجهزة الافتراضية بنجاح.';
        if ($output !== '') {
            $message .= ' '.$output;
        }

        return back()->with('success', $message);
    }
}
