{{--
    إدارة Ceph — OSDs، مجلدات، صحة، رسوم بيانية
    المتغيرات: $osds، $pools، $healthLabel، $poolChart، $apiError، $cacheAgeSeconds
--}}
@php
    use Illuminate\Support\Number;
@endphp
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'إدارة Ceph'])

@section('content')
    @if(!empty($apiError))
        <div class="alert alert-warning" role="alert">{{ $apiError }}</div>
    @endif

    @php
        $downCount = collect($osds ?? [])->where('state', 'down')->count();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">إدارة التخزين الموزّع (Ceph)</h1>
            <p class="text-muted small mb-0">حالة OSDs والمجلدات (Pools) من API</p>
            @if(isset($cacheAgeSeconds))
                <p class="text-muted small mb-0">آخر تحديث: منذ {{ $cacheAgeSeconds }} ثانية</p>
            @endif
        </div>
        @if($downCount > 0)
            <span class="badge rounded-pill bg-danger-subtle text-danger px-3 py-2">
                <i class="fa-solid fa-triangle-exclamation ms-1"></i> تحذير صحة: يوجد {{ $downCount }} OSD غير متاح
            </span>
        @else
            <span class="badge rounded-pill bg-success-subtle text-success px-3 py-2">
                <i class="fa-solid fa-heart-pulse ms-1"></i> {{ $healthLabel ?? 'HEALTH_OK' }}
            </span>
        @endif
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <h2 class="h6 mb-3">توزيع استخدام المجلدات (حسب البايت المستخدم من API)</h2>
                    <div style="max-height: 260px;">
                        <canvas id="cephPoolsChart" aria-label="رسم Ceph"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <h2 class="h6 mb-3">ملخص سريع</h2>
                    <ul class="list-unstyled small mb-0">
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">إجمالي OSDs</span>
                            <span class="fw-semibold">{{ count($osds ?? []) }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">قيد التشغيل</span>
                            <span class="fw-semibold text-success">{{ count($osds ?? []) - $downCount }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2">
                            <span class="text-muted">غير متاح</span>
                            <span class="fw-semibold {{ $downCount ? 'text-danger' : 'text-muted' }}">{{ $downCount }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-0">
            <div class="p-3 border-bottom">
                <h2 class="h6 mb-0">قائمة OSDs</h2>
            </div>
            @if(empty($osds))
                <div class="p-3 text-muted small">لا توجد بيانات OSD.</div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>OSD</th>
                            <th>العقدة</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($osds as $o)
                            <tr>
                                <td><code>osd.{{ $o['id'] }}</code></td>
                                <td>{{ $o['host'] }}</td>
                                <td>
                                    @if(($o['state'] ?? '') === 'up')
                                        <span class="badge bg-success-subtle text-success">Up</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">Down</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="p-3 border-bottom">
                <h2 class="h6 mb-0">إدارة المجلدات (Pools)</h2>
            </div>
            @if(empty($pools))
                <div class="p-3 text-muted small">لا توجد مجلدات في الاستجابة.</div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>اسم المجلد</th>
                            <th>عامل التكرار</th>
                            <th>عدد مجموعات PG</th>
                            <th>الاستخدام</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pools as $p)
                            <tr>
                                <td class="fw-semibold">{{ $p['name'] }}</td>
                                <td>{{ $p['replication'] }}</td>
                                <td>{{ $p['pg'] }}</td>
                                <td>{{ isset($p['bytes_used']) ? Number::fileSize((int) $p['bytes_used']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
(function () {
    'use strict';
    var el = document.getElementById('cephPoolsChart');
    if (!el || typeof Chart === 'undefined') return;

    var poolChart = @json($poolChart ?? ['labels' => [], 'data' => [], 'colors' => []]);
    var labels = poolChart.labels || [];
    var data = poolChart.data || [];
    var colors = poolChart.colors || [];

    if (labels.length === 0) {
        labels = ['لا توجد بيانات'];
        data = [1];
        colors = ['rgba(108, 117, 125, 0.45)'];
    }

    new Chart(el, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', rtl: true }
            }
        }
    });
})();
</script>
@endpush
