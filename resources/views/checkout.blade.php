{{--
    صفحة الدفع — مراجعة الطلب + محاكاة دفع (بطاقة / محفظة)
    التحقق من النموذج عبر needs-validation
--}}
@extends('layouts.app', ['layoutWithSidebar' => false, 'pageTitle' => 'الدفع'])

@section('content')
    @php
        $order = $order ?? [
            'kind' => 'vm',
            'ram' => 8,
            'cpu' => 4,
            'disk' => 120,
            'os' => 'ubuntu',
            'storage_type' => 'ssd',
            'monthly' => 186.50,
        ];
        $kindKey = $order['kind'] ?? 'vm';
        $kindLabel = match ($kindKey) {
            'ct' => 'حاوية (LXC)',
            'st' => 'تخزين (Ceph)',
            default => 'جهاز افتراضي (VM)',
        };
        $osSlug = $order['os'] ?? 'ubuntu';
        $osLabel = match ($osSlug) {
            'debian' => 'Debian 12',
            'windows' => 'Windows Server 2022',
            default => 'Ubuntu 22.04 LTS',
        };
        $st = $order['storage_type'] ?? 'ssd';
        $storageLabel = match ($st) {
            'hdd' => 'Ceph HDD',
            'local' => 'محلي (Local)',
            default => 'Ceph SSD',
        };
    @endphp

    <div class="container py-4 py-lg-5">
        <div class="row g-4 justify-content-center">
            <div class="col-lg-8">
                <h1 class="h4 fw-bold mb-4">مراجعة الطلب والدفع</h1>

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
                    </div>
                @endif

                {{-- قائمة مراجعة المواصفات --}}
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h2 class="h6 text-muted mb-3">تفاصيل الطلب</h2>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span>النوع</span>
                                <span class="fw-semibold">{{ $kindLabel }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span>الذاكرة / المعالج / القرص</span>
                                <span class="fw-semibold">{{ $order['ram'] }} ج.ب — {{ $order['cpu'] }} vCPU — {{ $order['disk'] }} ج.ب</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span>نظام التشغيل</span>
                                <span class="fw-semibold">{{ $osLabel }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span>التخزين</span>
                                <span class="fw-semibold">{{ $storageLabel }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0 border-0">
                                <span>الإجمالي الشهري</span>
                                <span class="fs-5 fw-bold text-primary">{{ number_format((float) ($order['monthly'] ?? 0), 2) }} ر.س</span>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- محاكاة الدفع — بطاقة أو محفظة --}}
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h2 class="h6 text-muted mb-3">طريقة الدفع (محاكاة)</h2>
                        <form method="POST" action="{{ route('provision.start') }}" class="needs-validation" novalidate id="checkoutForm">
                            @csrf
                            <input type="hidden" name="kind" value="{{ e($kindKey) }}">
                            <input type="hidden" name="ram" value="{{ (int) ($order['ram'] ?? 4) }}">
                            <input type="hidden" name="cpu" value="{{ (int) ($order['cpu'] ?? 2) }}">
                            <input type="hidden" name="disk" value="{{ (int) ($order['disk'] ?? 40) }}">
                            <input type="hidden" name="os" value="{{ e($osSlug) }}">
                            <input type="hidden" name="storage_type" value="{{ e($st) }}">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="card border rounded-4 p-3 h-100 w-100 payment-option" style="cursor:pointer;">
                                        <input class="form-check-input" type="radio" name="payMethod" value="card" checked>
                                        <span class="ms-2 fw-semibold"><i class="fa-regular fa-credit-card text-primary ms-1"></i> بطاقة ائتمان</span>
                                    </label>
                                </div>
                                <div class="col-md-6">
                                    <label class="card border rounded-4 p-3 h-100 w-100 payment-option" style="cursor:pointer;">
                                        <input class="form-check-input" type="radio" name="payMethod" value="wallet">
                                        <span class="ms-2 fw-semibold"><i class="fa-solid fa-wallet text-success ms-1"></i> محفظة إلكترونية</span>
                                    </label>
                                </div>
                            </div>

                            <div id="cardFields">
                                <div class="mb-3">
                                    <label class="form-label" for="cardName">الاسم على البطاقة</label>
                                    <input type="text" class="form-control" id="cardName" name="cardName" required placeholder="كما يظهر على البطاقة">
                                    <div class="invalid-feedback">يرجى إدخال الاسم.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="cardNumber">رقم البطاقة</label>
                                    <input type="text" class="form-control" id="cardNumber" name="cardNumber" required pattern="[0-9\s]{12,19}" placeholder="0000 0000 0000 0000" inputmode="numeric">
                                    <div class="invalid-feedback">رقم غير صالح.</div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label" for="exp">الانتهاء</label>
                                        <input type="text" class="form-control" id="exp" name="exp" required placeholder="MM/YY" pattern="^(0[1-9]|1[0-2])\/\d{2}$">
                                        <div class="invalid-feedback">صيغة MM/YY</div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label" for="cvv">CVV</label>
                                        <input type="text" class="form-control" id="cvv" name="cvv" required pattern="\d{3,4}">
                                        <div class="invalid-feedback">3 أو 4 أرقام</div>
                                    </div>
                                </div>
                            </div>

                            <div id="walletFields" class="d-none">
                                <div class="mb-3">
                                    <label class="form-label" for="walletId">معرف المحفظة</label>
                                    <input type="text" class="form-control" id="walletId" name="walletId" placeholder="ZDN-WALLET-XXXX">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill mt-4 py-3 fw-semibold">
                                <i class="fa-solid fa-circle-check ms-2"></i> تأكيد الطلب وبدء التشغيل
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';
    var form = document.getElementById('checkoutForm');
    if (!form) return;
    var cardBox = document.getElementById('cardFields');
    var walletBox = document.getElementById('walletFields');
    var radios = form.querySelectorAll('input[name="payMethod"]');

    function syncPay() {
        var m = form.querySelector('input[name="payMethod"]:checked').value;
        var cardReq = m === 'card';
        cardBox.classList.toggle('d-none', !cardReq);
        walletBox.classList.toggle('d-none', cardReq);
        ['cardName','cardNumber','exp','cvv'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.required = cardReq;
        });
        var wid = document.getElementById('walletId');
        if (wid) wid.required = !cardReq;
    }
    radios.forEach(function (r) { r.addEventListener('change', syncPay); });
    syncPay();
})();
</script>
@endpush
