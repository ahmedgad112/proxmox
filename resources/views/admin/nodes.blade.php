{{--
    العقد — قائمة عقد Proxmox مع إحصائيات ورسم بياني (Chart.js)
    المتغيرات: $nodes، $nodesChart، $apiError، $cacheAgeSeconds
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'العقد'])

@section('content')
    @if(!empty($apiError))
        <div class="alert alert-warning" role="alert">{{ $apiError }}</div>
    @endif

    <div class="mb-4">
        <h1 class="h4 fw-bold mb-0">العقد (Nodes)</h1>
        <p class="text-muted small mb-0">حالة العقد الفيزيائية في العنقود (من /cluster/resources و /nodes/…/status)</p>
        @if(isset($cacheAgeSeconds))
            <p class="text-muted small mb-0">آخر تحديث: منذ {{ $cacheAgeSeconds }} ثانية</p>
        @endif
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <h2 class="h6 mb-3">نظرة عامة — تحميل العقد (لقطة حالية)</h2>
            <div style="max-height: 280px;">
                <canvas id="nodesLoadChart" aria-label="رسم تحميل العقد"></canvas>
            </div>
        </div>
    </div>

    @if(empty($nodes))
        <div class="alert alert-light border text-muted">لا توجد عقد في الاستجابة أو تعذر التحميل.</div>
    @else
    <div class="row g-3">
        @foreach($nodes as $n)
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 mb-0"><i class="fa-solid fa-server text-primary ms-2"></i>{{ $n['name'] }}</h2>
                            @if(str_contains($n['disk_health'] ?? '', 'تحذير'))
                                <span class="badge bg-warning-subtle text-warning">قرص</span>
                            @else
                                <span class="badge bg-success-subtle text-success">{{ $n['status'] ?: 'OK' }}</span>
                            @endif
                        </div>
                        <ul class="list-unstyled small mb-0">
                            <li class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">مدة التشغيل</span>
                                <span class="fw-semibold">{{ $n['uptime'] }}</span>
                            </li>
                            <li class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">متوسط التحميل (1 / 5 / 15)</span>
                                <span class="fw-semibold" dir="ltr">{{ implode(' / ', $n['load']) }}</span>
                            </li>
                            <li class="py-2 border-bottom">
                                <span class="text-muted d-block mb-1">استخدام الذاكرة</span>
                                <div class="progress" style="height:8px;">
                                    <div class="progress-bar bg-success" style="width: {{ min(100, (int) $n['ram_pct']) }}%"></div>
                                </div>
                                <span class="small text-muted">{{ (int) $n['ram_pct'] }}%</span>
                            </li>
                            <li class="d-flex justify-content-between pt-2">
                                <span class="text-muted">صحة القرص المحلي</span>
                                <span class="fw-semibold">{{ $n['disk_health'] }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
(function () {
    'use strict';
    var el = document.getElementById('nodesLoadChart');
    if (!el || typeof Chart === 'undefined') return;

    var payload = @json($nodesChart ?? ['labels' => [], 'datasets' => []]);
    var labels = payload.labels || ['الآن'];
    var datasets = payload.datasets || [];

    if (datasets.length === 0) {
        datasets = [{
            label: 'لا توجد بيانات',
            data: [0],
            borderColor: 'rgba(108, 117, 125, 1)',
            backgroundColor: 'rgba(108, 117, 125, 0.08)',
            fill: true,
            tension: 0.35
        }];
    }

    new Chart(el, {
        type: 'line',
        data: {
            labels: labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', rtl: true } },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
})();
</script>
@endpush
