<?php

namespace App\View\Composers;

use App\Models\VirtualMachine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SidebarComposer
{
    public function compose(View $view): void
    {
        $vmCount = 0;
        $containerCount = 0;
        $storageCount = 0;
        $hostingCount = 0;

        $user = Auth::user();

        if ($user !== null && $user->role === 'user') {
            $userId = $user->getAuthIdentifier();

            $counts = Cache::remember(
                "sidebar.resource_counts.{$userId}",
                now()->addMinutes(5),
                function () use ($userId) {
                    return [
                        'vm' => VirtualMachine::query()
                            ->where('user_id', $userId)
                            ->where('type', 'qemu')
                            ->count(),
                        'container' => VirtualMachine::query()
                            ->where('user_id', $userId)
                            ->where('type', 'lxc')
                            ->count(),
                        'storage' => DB::table('storages')->where('user_id', $userId)->count(),
                        'hosting' => DB::table('web_hostings')->where('user_id', $userId)->count(),
                    ];
                }
            );

            $vmCount = (int) $counts['vm'];
            $containerCount = (int) $counts['container'];
            $storageCount = (int) $counts['storage'];
            $hostingCount = (int) $counts['hosting'];
        }

        $totalResources = $vmCount + $containerCount + $storageCount + $hostingCount;
        $sidebarHasNoResources = $user !== null
            && $user->role === 'user'
            && $totalResources === 0;

        $view->with([
            'vmCount' => $vmCount,
            'containerCount' => $containerCount,
            'storageCount' => $storageCount,
            'hostingCount' => $hostingCount,
            'sidebarHasNoResources' => $sidebarHasNoResources,
        ]);
    }
}
