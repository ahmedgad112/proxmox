{{--
    الحاويات (LXC) — من قاعدة البيانات للمستخدم الحالي
    المتغيرات: $containers
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'الحاويات'])

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">الحاويات (LXC)</h1>
            <p class="text-muted small mb-0">إدارة حاويات Linux من لوحة التحكم</p>
        </div>
    </div>

    @if($containers->isEmpty())
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5">
                <p class="text-muted mb-3">لا توجد حاويات (LXC) مرتبطة بحسابك بعد.</p>
                <a href="{{ route('builder') }}" class="btn btn-primary rounded-pill">
                    <i class="fa-solid fa-wand-magic-sparkles ms-1"></i> طلب خدمة من المنشئ
                </a>
            </div>
        </div>
    @else
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="p-3 border-bottom">
                <h2 class="h6 mb-0">قائمة الحاويات</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>المعرّف</th>
                            <th>الاسم</th>
                            <th>الحالة</th>
                            <th>العقدة</th>
                            <th>الموارد</th>
                            <th class="text-end">التحكم</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($containers as $ct)
                            <tr>
                                <td><code>{{ $ct['vmid'] }}</code></td>
                                <td class="fw-semibold">
                                    <a href="{{ route('vm.details', ['node' => $ct['node'], 'vmid' => $ct['vmid']]) }}" class="text-decoration-none text-dark">
                                        {{ $ct['name'] }}
                                    </a>
                                </td>
                                <td>
                                    @if(($ct['status'] ?? '') === 'running')
                                        <span class="badge bg-success-subtle text-success">يعمل</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">متوقف</span>
                                    @endif
                                </td>
                                <td>{{ $ct['node'] }}</td>
                                <td style="min-width: 200px;">
                                    <div class="small text-muted mb-1">CPU ({{ $ct['cpu_cores'] }} vCPU)</div>
                                    <div class="progress mb-2" style="height:6px;">
                                        <div class="progress-bar bg-primary" style="width: {{ min(100, (int) $ct['cpu_pct']) }}%"></div>
                                    </div>
                                    <div class="small text-muted mb-1">RAM ({{ $ct['ram_label'] }})</div>
                                    <div class="progress" style="height:6px;">
                                        <div class="progress-bar bg-success" style="width: {{ min(100, (int) $ct['ram_pct']) }}%"></div>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group flex-wrap" role="group">
                                        @if(($ct['status'] ?? '') === 'running')
                                            <form action="{{ route('vm.control', ['vmid' => $ct['vmid'], 'action' => 'stop']) }}" method="post" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="node" value="{{ $ct['node'] }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="إيقاف">
                                                    <i class="fa-solid fa-stop"></i> إيقاف
                                                </button>
                                            </form>
                                        @else
                                            <form action="{{ route('vm.control', ['vmid' => $ct['vmid'], 'action' => 'start']) }}" method="post" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="node" value="{{ $ct['node'] }}">
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="تشغيل">
                                                    <i class="fa-solid fa-play"></i> تشغيل
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button" class="btn btn-sm btn-outline-primary js-open-console-lxc"
                                                data-lxc-name="{{ $ct['name'] }}" data-bs-toggle="modal" data-bs-target="#lxcConsoleModal">
                                            <i class="fa-solid fa-terminal"></i> كونسول
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="lxcConsoleModal" tabindex="-1" aria-labelledby="lxcConsoleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header border-secondary">
                    <h2 class="modal-title fs-6" id="lxcConsoleModalLabel">كونسول الحاوية — <span id="lxcConsoleName">—</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body font-monospace small" style="min-height:60vh;">
                    <p class="text-secondary mb-2">$ lxc-attach -n <span id="lxcConsoleNameBody">—</span></p>
                    <p class="text-success">تم الاتصال بجلسة الطرفية (عرض تجريبي)</p>
                    <p class="mt-3"><span class="text-success">root@container:~#</span> <span class="opacity-75">▌</span></p>
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection

@push('scripts')
@if(!$containers->isEmpty())
<script>
(function () {
    'use strict';
    var modal = document.getElementById('lxcConsoleModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        if (!btn || !btn.classList.contains('js-open-console-lxc')) return;
        var name = btn.getAttribute('data-lxc-name') || 'LXC';
        var t = document.getElementById('lxcConsoleName');
        var b = document.getElementById('lxcConsoleNameBody');
        if (t) t.textContent = name;
        if (b) b.textContent = name;
    });
})();
</script>
@endif
@endpush
