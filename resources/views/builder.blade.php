{{--
    منشئ المواصفات — عمودان: يمينًا المدخلات، يسارًا ملخص لاصق (sticky) بتأثير زجاجي
    السعر يُحسب في المتصفح (محاكاة) — راجع السكربت في الأسفل
--}}
@extends('layouts.app', ['layoutWithSidebar' => false, 'pageTitle' => 'منشئ الخدمة'])

@section('extra_styles')
    <style>
        /* شريط المنزلقات — لمسة بصرية أوضح */
        .form-range::-webkit-slider-thumb { background: var(--zdn-primary); }
        .form-range::-moz-range-thumb { background: var(--zdn-primary); }
    </style>
@endsection

@section('content')
    <div class="container py-4 py-lg-5">
        <div class="row g-4 align-items-start">
            {{-- في RTL: العمود الأول يظهر يمين الشاشة — المدخلات --}}
            <div class="col-lg-7 order-1">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h1 class="h4 fw-bold mb-1">تكوين الخدمة</h1>
                        <p class="text-muted small mb-4">اختر النوع ثم ضبط الموارد — يتم تحديث السعر فورًا.</p>

                        {{-- تبويبات النوع: VM / Container / Storage --}}
                        <ul class="nav nav-pills mb-4 gap-2 flex-wrap" id="builderTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active rounded-pill px-4" id="tab-vm" data-bs-toggle="pill"
                                        data-bs-target="#pane-vm" type="button" role="tab" data-kind="vm">
                                    <i class="fa-solid fa-computer ms-1"></i> VM
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-pill px-4" id="tab-ct" data-bs-toggle="pill"
                                        data-bs-target="#pane-ct" type="button" role="tab" data-kind="ct">
                                    <i class="fa-solid fa-box ms-1"></i> حاوية
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-pill px-4" id="tab-st" data-bs-toggle="pill"
                                        data-bs-target="#pane-st" type="button" role="tab" data-kind="st">
                                    <i class="fa-solid fa-hard-drive ms-1"></i> تخزين
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content" id="builderTabContent">
                            {{-- محتوى مشترك: المنزلقات + نظام التشغيل + نوع التخزين --}}
                            <div class="tab-pane fade show active" id="pane-vm" role="tabpanel" aria-labelledby="tab-vm">
                                <p class="small text-muted">جهاز افتراضي كامل (KVM) — مرن للإنتاج.</p>
                            </div>
                            <div class="tab-pane fade" id="pane-ct" role="tabpanel" aria-labelledby="tab-ct">
                                <p class="small text-muted">حاوية LXC خفيفة الوزن.</p>
                            </div>
                            <div class="tab-pane fade" id="pane-st" role="tabpanel" aria-labelledby="tab-st">
                                <p class="small text-muted">مساحة كتلة موزعة عبر Ceph.</p>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- منزلقات RAM / CPU / Disk --}}
                        <div class="mb-4">
                            <label class="form-label d-flex justify-content-between" for="rangeRam">
                                <span><i class="fa-solid fa-memory text-primary ms-1"></i> الذاكرة (RAM)</span>
                                <span id="ramVal" class="fw-semibold text-primary">4 جيجابايت</span>
                            </label>
                            <input type="range" class="form-range" id="rangeRam" min="1" max="64" step="1" value="4">
                        </div>
                        <div class="mb-4">
                            <label class="form-label d-flex justify-content-between" for="rangeCpu">
                                <span><i class="fa-solid fa-microchip text-primary ms-1"></i> المعالج (vCPU)</span>
                                <span id="cpuVal" class="fw-semibold text-primary">2 نواة</span>
                            </label>
                            <input type="range" class="form-range" id="rangeCpu" min="1" max="32" step="1" value="2">
                        </div>
                        <div class="mb-4">
                            <label class="form-label d-flex justify-content-between" for="rangeDisk">
                                <span><i class="fa-solid fa-hard-drive text-primary ms-1"></i> القرص</span>
                                <span id="diskVal" class="fw-semibold text-primary">40 جيجابايت</span>
                            </label>
                            <input type="range" class="form-range" id="rangeDisk" min="20" max="2000" step="10" value="40">
                        </div>

                        {{-- قائمة أنظمة التشغيل مع أيقونات --}}
                        <div class="mb-4">
                            <label class="form-label" for="osSelect">نظام التشغيل</label>
                            <div class="input-group">
                                <span class="input-group-text" id="osIcon"><i class="fa-brands fa-ubuntu"></i></span>
                                <select class="form-select" id="osSelect" aria-describedby="osIcon">
                                    <option value="ubuntu" data-icon="fa-brands fa-ubuntu">Ubuntu 22.04 LTS</option>
                                    <option value="debian" data-icon="fa-brands fa-debian">Debian 12</option>
                                    <option value="windows" data-icon="fa-brands fa-windows">Windows Server 2022</option>
                                </select>
                            </div>
                        </div>

                        {{-- نوع التخزين: Ceph SSD / HDD --}}
                        <div class="mb-2">
                            <span class="form-label d-block">نوع التخزين (Ceph)</span>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <label class="card border h-100 p-3 rounded-4 cursor-pointer storage-option">
                                        <input class="form-check-input" type="radio" name="storageType" id="stSsd" value="ssd" checked>
                                        <span class="ms-2 fw-semibold"><i class="fa-solid fa-bolt text-warning ms-1"></i> SSD</span>
                                        <span class="d-block small text-muted mt-1">أداء أعلى — تكلفة إضافية</span>
                                    </label>
                                </div>
                                <div class="col-sm-6">
                                    <label class="card border h-100 p-3 rounded-4 cursor-pointer storage-option">
                                        <input class="form-check-input" type="radio" name="storageType" id="stHdd" value="hdd">
                                        <span class="ms-2 fw-semibold"><i class="fa-solid fa-database text-secondary ms-1"></i> HDD</span>
                                        <span class="d-block small text-muted mt-1">تكلفة أقل — سعة أوسع</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- عمود الملخص — sticky + زجاجي --}}
            <div class="col-lg-5 order-2">
                <div class="position-sticky zdn-glass-card rounded-4 p-4" style="top: 88px;">
                    <h2 class="h5 fw-bold mb-3">ملخص الطلب</h2>
                    <ul class="list-unstyled small mb-4 text-muted" id="summaryList">
                        {{-- يُملأ بالجافاسكربت --}}
                    </ul>
                    <div class="d-flex justify-content-between align-items-baseline mb-4">
                        <span class="fw-semibold">الإجمالي التقريبي / شهر</span>
                        <span class="fs-3 fw-bold text-primary" id="priceTotal">0 ر.س</span>
                    </div>
                    <a href="{{ route('checkout') }}" class="btn btn-primary w-100 rounded-pill py-3 fw-semibold shadow-sm" id="btnCheckout">
                        <i class="fa-solid fa-credit-card ms-2"></i> الانتقال للدفع
                    </a>
                    <p class="text-muted small mt-2 mb-0 text-center">يتطلب تسجيل الدخول لإتمام الطلب.</p>
                    <p class="text-center text-muted small mt-3 mb-0">يمكنك مراجعة التفاصيل قبل التأكيد.</p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';
    // === ثوابت تسعير بسيطة (محاكاة) — استبدلها بقيم من الخادم لاحقًا ===
    var BASE = { vm: 35, ct: 20, st: 10 };
    var RAM_PRICE = 2.5;
    var CPU_PRICE = 8;
    var DISK_PRICE_SSD = 0.12;
    var DISK_PRICE_HDD = 0.05;

    var kind = 'vm';
    var ramEl = document.getElementById('rangeRam');
    var cpuEl = document.getElementById('rangeCpu');
    var diskEl = document.getElementById('rangeDisk');
    var osEl = document.getElementById('osSelect');
    var sumEl = document.getElementById('summaryList');
    var priceEl = document.getElementById('priceTotal');
    var btnCheckout = document.getElementById('btnCheckout');

    function activeStorage() {
        var s = document.querySelector('input[name="storageType"]:checked');
        return s ? s.value : 'ssd';
    }

    function formatKind(k) {
        if (k === 'vm') return 'جهاز افتراضي (VM)';
        if (k === 'ct') return 'حاوية (LXC)';
        return 'تخزين (Ceph)';
    }

    function recalc() {
        var ram = parseInt(ramEl.value, 10);
        var cpu = parseInt(cpuEl.value, 10);
        var disk = parseInt(diskEl.value, 10);
        var st = activeStorage();
        var dp = st === 'ssd' ? DISK_PRICE_SSD : DISK_PRICE_HDD;
        var base = BASE[kind] || BASE.vm;
        var total = base + ram * RAM_PRICE + cpu * CPU_PRICE + disk * dp;
        if (osEl.value === 'windows') total += 25;

        document.getElementById('ramVal').textContent = ram + ' جيجابايت';
        document.getElementById('cpuVal').textContent = cpu + ' نواة';
        document.getElementById('diskVal').textContent = disk + ' جيجابايت';

        var osText = osEl.options[osEl.selectedIndex].text;
        sumEl.innerHTML = ''
            + '<li class="mb-2"><i class="fa-solid fa-layer-group text-primary ms-1"></i> ' + formatKind(kind) + '</li>'
            + '<li class="mb-2"><i class="fa-solid fa-memory text-primary ms-1"></i> RAM: ' + ram + ' ج.ب</li>'
            + '<li class="mb-2"><i class="fa-solid fa-microchip text-primary ms-1"></i> CPU: ' + cpu + '</li>'
            + '<li class="mb-2"><i class="fa-solid fa-hard-drive text-primary ms-1"></i> قرص: ' + disk + ' ج.ب (' + (st === 'ssd' ? 'SSD' : 'HDD') + ')</li>'
            + '<li><i class="fa-brands fa-linux text-primary ms-1"></i> ' + osText + '</li>';

        var rounded = Math.round(total * 100) / 100;
        priceEl.textContent = rounded + ' ر.س';

        if (btnCheckout) {
            var params = new URLSearchParams({
                kind: kind,
                ram: String(ram),
                cpu: String(cpu),
                disk: String(disk),
                os: osEl.value,
                storage_type: st,
                monthly: String(rounded)
            });
            btnCheckout.setAttribute('href', @json(route('checkout')) + '?' + params.toString());
        }
    }

    ['input', 'change'].forEach(function (ev) {
        ramEl.addEventListener(ev, recalc);
        cpuEl.addEventListener(ev, recalc);
        diskEl.addEventListener(ev, recalc);
    });
    osEl.addEventListener('change', function () {
        var opt = osEl.options[osEl.selectedIndex];
        var ic = opt.getAttribute('data-icon') || 'fa-brands fa-ubuntu';
        document.querySelector('#osIcon i').className = ic;
        recalc();
    });
    document.querySelectorAll('input[name="storageType"]').forEach(function (r) {
        r.addEventListener('change', recalc);
    });

    document.querySelectorAll('#builderTabs button[data-kind]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function (e) {
            kind = e.target.getAttribute('data-kind') || 'vm';
            recalc();
        });
    });

    recalc();
})();
</script>
@endpush
