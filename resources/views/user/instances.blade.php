{{--
    صفحة الأجهزة الافتراضية — QEMU من قاعدة البيانات للمستخدم الحالي
    المتغيرات: $instances، $nodeOptions
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'أجهزتي الافتراضية'])

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">أجهزتي الافتراضية</h1>
            <p class="text-muted small mb-0">فلترة وتصفية متقدمة</p>
        </div>
    </div>

    @if($instances->isEmpty())
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5">
                <p class="text-muted mb-3">لا توجد أجهزة افتراضية (QEMU) مرتبطة بحسابك بعد.</p>
                <a href="{{ route('builder') }}" class="btn btn-primary rounded-pill">
                    <i class="fa-solid fa-wand-magic-sparkles ms-1"></i> طلب خدمة من المنشئ
                </a>
            </div>
        </div>
    @else
    {{-- شريط فلترة --}}
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3">
            <form class="row g-2 align-items-end" id="instanceFilterForm" onsubmit="return false;">
                <div class="col-md-4">
                    <label class="form-label small mb-1" for="qSearch">بحث بالاسم أو المعرّف</label>
                    <input type="search" class="form-control" id="qSearch" placeholder="مثال: prod أو 100">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="qStatus">الحالة</label>
                    <select class="form-select" id="qStatus">
                        <option value="">الكل</option>
                        <option value="running">يعمل</option>
                        <option value="stopped">متوقف</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="qNode">العقدة</label>
                    <select class="form-select" id="qNode">
                        <option value="">الكل</option>
                        @foreach($nodeOptions ?? [] as $n)
                            <option value="{{ $n }}">{{ $n }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-outline-secondary w-100" id="btnResetFilter">مسح</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="instancesTable">
                <thead class="table-light">
                    <tr>
                        <th>الاسم</th>
                        <th>VMID</th>
                        <th>العقدة</th>
                        <th>الحالة</th>
                        <th style="min-width: 220px;">الموارد (استخدام)</th>
                        <th>القرص</th>
                        <th class="text-end">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($instances as $vm)
                        <tr data-name="{{ strtolower($vm['name']) }}" data-id="{{ $vm['vmid'] }}"
                            data-status="{{ $vm['status'] }}" data-node="{{ $vm['node'] }}">
                            <td class="fw-semibold">
                                <a href="{{ route('vm.details', ['node' => $vm['node'], 'vmid' => $vm['vmid']]) }}" class="text-decoration-none text-dark">
                                    {{ $vm['name'] }}
                                </a>
                            </td>
                            <td><code>{{ $vm['vmid'] }}</code></td>
                            <td>{{ $vm['node'] }}</td>
                            <td>
                                @if($vm['status'] === 'running')
                                    <span class="badge bg-success-subtle text-success">يعمل</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">متوقف</span>
                                @endif
                            </td>
                            <td>
                                <div class="small text-muted mb-1">CPU ({{ $vm['cpu_cores'] }} vCPU)</div>
                                <div class="progress mb-2" style="height:6px;">
                                    <div class="progress-bar bg-primary" style="width: {{ min(100, (int) $vm['cpu_pct']) }}%"></div>
                                </div>
                                <div class="small text-muted mb-1">RAM ({{ $vm['ram_label'] }})</div>
                                <div class="progress" style="height:6px;">
                                    <div class="progress-bar bg-success" style="width: {{ min(100, (int) $vm['ram_pct']) }}%"></div>
                                </div>
                            </td>
                            <td class="small">{{ $vm['disk_label'] }}</td>
                            <td class="text-end">
                                <a href="{{ route('vm.details', ['node' => $vm['node'], 'vmid' => $vm['vmid']]) }}" class="btn btn-sm btn-outline-primary">تفاصيل</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
@endsection

@push('scripts')
@if(!$instances->isEmpty())
<script>
(function () {
    'use strict';
    var tbody = document.querySelector('#instancesTable tbody');
    var q = document.getElementById('qSearch');
    var st = document.getElementById('qStatus');
    var nd = document.getElementById('qNode');
    var btn = document.getElementById('btnResetFilter');
    if (!tbody || !q || !st || !nd || !btn) return;

    function apply() {
        var term = (q.value || '').toLowerCase().trim();
        var fs = st.value;
        var fn = nd.value;
        tbody.querySelectorAll('tr').forEach(function (row) {
            var name = row.getAttribute('data-name') || '';
            var id = row.getAttribute('data-id') || '';
            var okName = !term || name.indexOf(term) !== -1 || id.indexOf(term) !== -1;
            var okSt = !fs || row.getAttribute('data-status') === fs;
            var okNd = !fn || row.getAttribute('data-node') === fn;
            row.classList.toggle('d-none', !(okName && okSt && okNd));
        });
    }

    ['input', 'change'].forEach(function (ev) {
        q.addEventListener(ev, apply);
        st.addEventListener(ev, apply);
        nd.addEventListener(ev, apply);
    });
    btn.addEventListener('click', function () {
        q.value = '';
        st.value = '';
        nd.value = '';
        apply();
    });
})();
</script>
@endif
@endpush
