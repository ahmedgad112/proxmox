{{--
    لوحة المدير — إحصائيات العنقود، رسم بياني لـ Ceph، سجل نشاط
    المتغيرات: $cluster، $activities، $cephChart، $apiError، $cacheAgeSeconds
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'لوحة المدير'])

@section('content')
    @if(!empty($apiError))
        <div class="alert alert-warning" role="alert">{{ $apiError }}</div>
    @endif

    @if(session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">نظرة عامة على العنقود</h1>
            <p class="text-muted small mb-0">بيانات من Proxmox / Ceph (مخزّنة مؤقتًا ١ دقيقة لتسريع الصفحة)</p>
            @if(isset($cacheAgeSeconds))
                <p class="text-muted small mb-0">آخر تحديث: منذ {{ $cacheAgeSeconds }} ثانية</p>
            @endif
        </div>
        <form action="{{ route('admin.vms.sync') }}" method="post" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-primary rounded-pill px-3">
                <i class="fa-solid fa-rotate ms-1"></i> مزامنة الأجهزة الآن
            </button>
        </form>
    </div>

    {{-- صف إحصائيات العنقود --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">استخدام CPU (العقدة {{ config('services.proxmox.node') }})</p>
                    <p class="fs-3 fw-bold text-primary mb-2">{{ (int) ($cluster['cpu_pct'] ?? 0) }}%</p>
                    <div class="progress" style="height:8px;">
                        <div class="progress-bar" style="width: {{ min(100, (int) ($cluster['cpu_pct'] ?? 0)) }}%"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">استخدام RAM (العقدة {{ config('services.proxmox.node') }})</p>
                    <p class="fs-3 fw-bold text-success mb-2">{{ (int) ($cluster['ram_pct'] ?? 0) }}%</p>
                    <div class="progress" style="height:8px;">
                        <div class="progress-bar bg-success" style="width: {{ min(100, (int) ($cluster['ram_pct'] ?? 0)) }}%"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">صحة تكرار Ceph</p>
                    <p class="fs-5 fw-bold text-success mb-0"><i class="fa-solid fa-heart-pulse ms-1"></i> {{ $cluster['ceph_health'] ?? '—' }}</p>
                    <p class="small text-muted mb-0">{{ ($cluster['ceph_subtitle'] ?? '') !== '' ? $cluster['ceph_subtitle'] : 'ملخص من واجهة البرمجة' }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <h2 class="h6 mb-3">Ceph — OSDs والمجلدات (Pools)</h2>
                    <canvas id="cephChart" height="120" aria-label="رسم بياني لـ Ceph"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <h2 class="h6 mb-3">نشاط حديث</h2>
                    @if(empty($activities))
                        <p class="text-muted small mb-0">لا يوجد سجل نشاط متصل بعد — يمكن ربطه بقاعدة البيانات لاحقًا.</p>
                    @else
                    <ul class="list-group list-group-flush">
                        @foreach($activities as $a)
                            <li class="list-group-item px-0">
                                <span class="small text-muted d-block">{{ $a['time'] }}</span>
                                <span>{{ $a['msg'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
(function () {
    'use strict';
    var el = document.getElementById('cephChart');
    if (!el || typeof Chart === 'undefined') return;

    var chartPayload = @json($cephChart ?? ['labels' => [], 'data' => [], 'colors' => []]);
    var labels = chartPayload.labels || [];
    var data = chartPayload.data || [];
    var colors = chartPayload.colors || [];

    if (labels.length === 0) {
        labels = ['لا توجد بيانات'];
        data = [0];
        colors = ['rgba(108, 117, 125, 0.35)'];
    }

    new Chart(el, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'OSD / حجم المجلد (GiB للمجلدات)',
                data: data,
                backgroundColor: colors,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
})();
</script>
@endpush
