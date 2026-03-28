{{--
    شريط جانبي — Zero Down Network
    يُحدَّد $sidebarRole من الـ Controller أو من auth()->user()->role
--}}
@php
    $role = $sidebarRole ?? (auth()->check() ? auth()->user()->role : 'user');
@endphp

<div class="px-2">
    @if(auth()->check() && $role === 'user')
        {{-- قسم المستخدم — الخدمات السحابية والحساب --}}
        <p class="small text-muted text-uppercase mb-2 px-2">القائمة</p>

        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('user.dashboard') ? 'active' : '' }}"
               href="{{ route('user.dashboard') }}">
                <i class="fa-solid fa-gauge-high ms-2"></i> الرئيسية (Dashboard)
            </a>
        </nav>

        <p class="small text-muted fw-semibold mb-2 px-2 mt-3">
            <span class="text-uppercase" style="letter-spacing: 0.04em;">Services</span>
            <span class="fw-normal">(الخدمات السحابية)</span>
        </p>
        <nav class="nav flex-column">
            <a class="nav-link d-flex align-items-center justify-content-between gap-2 {{ request()->routeIs('user.instances', 'vm.details', 'vm.metrics') ? 'active' : '' }}"
               href="{{ route('user.instances') }}">
                <span class="min-w-0 text-truncate"><i class="fa-solid fa-server ms-2"></i> الأجهزة الافتراضية (VMs)</span>
                <span class="badge rounded-pill flex-shrink-0 {{ ($vmCount ?? 0) > 0 ? 'bg-primary' : 'bg-secondary opacity-75' }}">{{ $vmCount ?? 0 }}</span>
            </a>
            <a class="nav-link d-flex align-items-center justify-content-between gap-2 {{ request()->routeIs('user.containers') ? 'active' : '' }}"
               href="{{ route('user.containers') }}">
                <span class="min-w-0 text-truncate"><i class="fa-solid fa-box-open ms-2"></i> الحاويات (LXC Containers)</span>
                <span class="badge rounded-pill flex-shrink-0 {{ ($containerCount ?? 0) > 0 ? 'bg-primary' : 'bg-secondary opacity-75' }}">{{ $containerCount ?? 0 }}</span>
            </a>
            <a class="nav-link d-flex align-items-center justify-content-between gap-2 {{ request()->routeIs('user.storage') ? 'active' : '' }}"
               href="{{ route('user.storage') }}">
                <span class="min-w-0 text-truncate"><i class="fa-solid fa-database ms-2"></i> التخزين السحابي (Ceph Storage)</span>
                <span class="badge rounded-pill flex-shrink-0 {{ ($storageCount ?? 0) > 0 ? 'bg-primary' : 'bg-secondary opacity-75' }}">{{ $storageCount ?? 0 }}</span>
            </a>
            <a class="nav-link d-flex align-items-center justify-content-between gap-2 {{ request()->routeIs('user.hostings') ? 'active' : '' }}"
               href="{{ route('user.hostings') }}">
                <span class="min-w-0 text-truncate"><i class="fa-solid fa-globe ms-2"></i> استضافة المواقع (Web Hosting)</span>
                <span class="badge rounded-pill flex-shrink-0 {{ ($hostingCount ?? 0) > 0 ? 'bg-primary' : 'bg-secondary opacity-75' }}">{{ $hostingCount ?? 0 }}</span>
            </a>
        </nav>

        <p class="small text-muted fw-semibold mb-2 px-2 mt-3">
            <span class="text-uppercase" style="letter-spacing: 0.04em;">Account</span>
            <span class="fw-normal">(الحساب)</span>
        </p>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('user.profile') ? 'active' : '' }}"
               href="{{ route('user.profile') }}">
                <i class="fa-solid fa-user-gear ms-2"></i> الملف الشخصي (Profile)
            </a>
            <a class="nav-link {{ request()->routeIs('user.support') ? 'active' : '' }}"
               href="{{ route('user.support') }}">
                <i class="fa-solid fa-headset ms-2"></i> الدعم الفني (Support)
            </a>
        </nav>

        @if(!empty($sidebarHasNoResources))
            <div class="px-2 mt-3 pt-3 border-top border-secondary border-opacity-25">
                <a href="{{ route('builder') }}" class="btn btn-sm btn-outline-primary w-100 rounded-pill">
                    طلب خدمة جديدة
                </a>
            </div>
        @endif

    @elseif(auth()->check() && $role === 'admin')
        {{-- قسم المدير — البنية التحتية والنظام --}}
        <p class="small text-muted text-uppercase mb-2 px-2">القائمة</p>

        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
               href="{{ route('admin.dashboard') }}">
                <i class="fa-solid fa-chart-pie ms-2"></i> نظرة عامة (Overview)
            </a>
        </nav>

        <p class="small text-muted fw-semibold mb-2 px-2 mt-3">
            <span class="text-uppercase" style="letter-spacing: 0.04em;">Infrastructure</span>
            <span class="fw-normal">(البنية التحتية)</span>
        </p>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('admin.nodes') ? 'active' : '' }}"
               href="{{ route('admin.nodes') }}">
                <i class="fa-solid fa-network-wired ms-2"></i> العقد (Nodes)
            </a>
            <a class="nav-link {{ request()->routeIs('admin.ceph') ? 'active' : '' }}"
               href="{{ route('admin.ceph') }}">
                <i class="fa-solid fa-shield-halved ms-2"></i> إدارة الـ Ceph
            </a>
            <a class="nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}"
               href="{{ route('admin.users') }}">
                <i class="fa-solid fa-users ms-2"></i> المستخدمين (Users)
            </a>
            <a class="nav-link {{ request()->routeIs('admin.vms') ? 'active' : '' }}"
               href="{{ route('admin.vms') }}">
                <i class="fa-solid fa-microchip ms-2"></i> جميع الأجهزة (Global Resources)
            </a>
        </nav>

        <p class="small text-muted fw-semibold mb-2 px-2 mt-3">
            <span class="text-uppercase" style="letter-spacing: 0.04em;">System</span>
            <span class="fw-normal">(النظام)</span>
        </p>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('admin.logs') ? 'active' : '' }}"
               href="{{ route('admin.logs') }}">
                <i class="fa-solid fa-clipboard-list ms-2"></i> السجلات (Activity Logs)
            </a>
            <a class="nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}"
               href="{{ route('admin.settings') }}">
                <i class="fa-solid fa-sliders ms-2"></i> الإعدادات (Settings)
            </a>
        </nav>

    @else
        {{-- احتياطي عند غياب الدور المتوقع --}}
        <p class="small text-muted text-uppercase mb-2 px-2">القائمة</p>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('user.dashboard') ? 'active' : '' }}"
               href="{{ route('user.dashboard') }}">
                <i class="fa-solid fa-gauge-high ms-2"></i> الرئيسية (Dashboard)
            </a>
        </nav>
    @endif
</div>
