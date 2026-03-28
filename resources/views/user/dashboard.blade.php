{{--
    لوحة المستخدم — إحصائيات سريعة، جدول الأجهزة، مودال كونسول بملء الشاشة
    المتغيرات من الـ Controller: $stats، $instances، $apiError، $syncPendingMessage
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'لوحة التحكم'])

@section('content')
    @if(!empty($syncPendingMessage))
        <div class="alert alert-info" role="alert">{{ $syncPendingMessage }}</div>
    @endif
    @if(!empty($apiError))
        <div class="alert alert-warning" role="alert">{{ $apiError }}</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">مرحبًا، {{ auth()->user()->name }}</h1>
            <p class="text-muted small mb-0">نظرة سريعة على مواردك</p>
        </div>
        <a href="{{ route('builder') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus ms-1"></i> جهاز جديد</a>
    </div>

    {{-- بطاقات إحصائيات --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">عدد الأجهزة النشطة</p>
                    <p class="fs-3 fw-bold text-primary mb-0">{{ $stats['active_vms'] ?? 0 }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">إجمالي الرامات المخصصة</p>
                    <p class="fs-3 fw-bold text-success mb-0">{{ number_format((float) ($stats['total_ram_gb'] ?? 0), 2) }} ج.ب</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">مساحة التخزين المستخدمة (تقدير من الأقراص)</p>
                    <p class="fs-3 fw-bold text-dark mb-0">{{ number_format((float) ($stats['storage_used_gb'] ?? 0), 2) }} ج.ب</p>
                </div>
            </div>
        </div>
    </div>

    {{-- جدول الأجهزة --}}
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">أجهزتي (QEMU)</h2>
                <a href="{{ route('user.instances') }}" class="small text-decoration-none">عرض الكل</a>
            </div>
            @if(empty($instances))
                <div class="p-4 text-muted text-center small">
                    @if(!empty($syncPendingMessage))
                        —
                    @else
                        <p class="mb-2">لا توجد أجهزة QEMU مرتبطة بحسابك بعد.</p>
                        <a href="{{ route('builder') }}" class="btn btn-sm btn-primary rounded-pill">طلب خدمة من المنشئ</a>
                    @endif
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>الاسم</th>
                            <th>المعرّف</th>
                            <th>الحالة</th>
                            <th>الموارد</th>
                            <th class="text-end">التحكم</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($instances as $vm)
                            <tr>
                                <td class="fw-semibold">
                                    <a href="{{ route('vm.details', ['node' => $vm['node'], 'vmid' => $vm['vmid']]) }}" class="text-decoration-none text-dark">
                                        {{ $vm['name'] }}
                                    </a>
                                </td>
                                <td><code>{{ $vm['vmid'] }}</code></td>
                                <td>
                                    @if(($vm['status'] ?? '') === 'running')
                                        <span class="zdn-status-dot zdn-status-dot--live" title="يعمل"></span>
                                        <span class="small text-success">يعمل</span>
                                    @else
                                        <span class="zdn-status-dot zdn-status-dot--off" title="متوقف"></span>
                                        <span class="small text-muted">{{ $vm['status'] ?? 'متوقف' }}</span>
                                    @endif
                                </td>
                                <td style="min-width: 180px;">
                                    <div class="small text-muted mb-1">CPU</div>
                                    <div class="progress mb-2" style="height:6px;">
                                        <div class="progress-bar bg-primary" style="width: {{ min(100, (int) ($vm['cpu'] ?? 0)) }}%"></div>
                                    </div>
                                    <div class="small text-muted mb-1">RAM</div>
                                    <div class="progress" style="height:6px;">
                                        <div class="progress-bar bg-success" style="width: {{ min(100, (int) ($vm['ram'] ?? 0)) }}%"></div>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-primary js-open-console"
                                                data-vm-name="{{ $vm['name'] }}" data-bs-toggle="modal" data-bs-target="#consoleModal">
                                            <i class="fa-solid fa-terminal"></i> كونسول
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                            إجراءات
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end text-end">
                                            <li>
                                                <form action="{{ route('vm.control', ['vmid' => $vm['vmid'], 'action' => 'start']) }}" method="post" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="node" value="{{ $vm['node'] }}">
                                                    <button type="submit" class="dropdown-item"><i class="fa-solid fa-play ms-2 text-success"></i> تشغيل</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form action="{{ route('vm.control', ['vmid' => $vm['vmid'], 'action' => 'stop']) }}" method="post" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="node" value="{{ $vm['node'] }}">
                                                    <button type="submit" class="dropdown-item"><i class="fa-solid fa-stop ms-2 text-danger"></i> إيقاف</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form action="{{ route('vm.control', ['vmid' => $vm['vmid'], 'action' => 'reboot']) }}" method="post" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="node" value="{{ $vm['node'] }}">
                                                    <button type="submit" class="dropdown-item"><i class="fa-solid fa-rotate-right ms-2 text-primary"></i> إعادة تشغيل</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form action="{{ route('vm.control', ['vmid' => $vm['vmid'], 'action' => 'shutdown']) }}" method="post" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="node" value="{{ $vm['node'] }}">
                                                    <button type="submit" class="dropdown-item"><i class="fa-solid fa-power-off ms-2 text-warning"></i> إيقاف نظيف</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

    {{-- مودال الكونسول بملء الشاشة --}}
    <div class="modal fade" id="consoleModal" tabindex="-1" aria-labelledby="consoleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header border-secondary">
                    <h2 class="modal-title fs-6" id="consoleModalLabel">كونسول — <span id="consoleVmName">—</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body font-monospace small" id="consoleBody" style="min-height:60vh;">
                    <p class="text-secondary mb-2">$ ssh root@{{ request()->getHost() }}</p>
                    <p class="text-success">Connected to VM serial — press Enter to activate</p>
                    <p class="text-light mt-3">Welcome to Ubuntu 22.04 LTS (GNU/Linux 5.15 x86_64)</p>
                    <p class="text-secondary">* Documentation:  https://help.ubuntu.com</p>
                    <p class="text-light mt-2"><span class="text-success">root@{{ ($instances[0]['name'] ?? 'vm') }}:~#</span> <span class="opacity-75">▌</span></p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';
    var modal = document.getElementById('consoleModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        if (!btn || !btn.classList.contains('js-open-console')) return;
        var name = btn.getAttribute('data-vm-name') || 'VM';
        var title = document.getElementById('consoleVmName');
        if (title) title.textContent = name;
    });
})();
</script>
@endpush
