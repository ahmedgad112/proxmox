{{--
    تفاصيل جهاز QEMU — Proxmox مباشر، Chart.js، إجراءات عبر AJAX
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'تفاصيل الجهاز'])

@section('extra_styles')
    <style>
        .vm-action-btn {
            min-height: 3.25rem;
            font-weight: 600;
        }
        .vm-action-btn:disabled {
            opacity: 0.45;
            pointer-events: none;
        }
        .vm-chart-wrap {
            position: relative;
            height: 180px;
            max-width: 220px;
            margin-inline: auto;
        }
        .vm-metric-label {
            font-size: 0.8rem;
            color: #64748b;
        }
    </style>
@endsection

@section('content')
    @if(!empty($apiError))
        <div class="alert alert-warning" role="alert">{{ $apiError }}</div>
    @endif

    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <a href="{{ route('user.dashboard') }}" class="btn btn-outline-secondary rounded-pill">
                <i class="fa-solid fa-arrow-right ms-1"></i> العودة للوحة
            </a>
            <div>
                <h1 class="h4 fw-bold mb-1">{{ $vmName }}</h1>
                <p class="text-muted small mb-0">
                    VMID <code>{{ $vmid }}</code>
                    <span class="mx-2">|</span>
                    العقدة <code>{{ $node }}</code>
                </p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($isRunning)
                <span class="zdn-status-dot zdn-status-dot--live" aria-hidden="true"></span>
                <span class="badge bg-success rounded-pill px-3 py-2">يعمل</span>
            @else
                <span class="zdn-status-dot zdn-status-dot--off" aria-hidden="true"></span>
                <span class="badge bg-secondary rounded-pill px-3 py-2">متوقف — {{ $vmStatus }}</span>
            @endif
        </div>
    </div>

    {{-- إجراءات سريعة --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <p class="text-muted small mb-3">إجراءات سريعة</p>
            <div class="row g-2 g-md-3">
                <div class="col-6 col-md">
                    <button type="button" class="btn btn-success w-100 vm-action-btn js-vm-control rounded-4"
                            data-action="start"
                            data-url="{{ route('vm.control', ['vmid' => $vmid, 'action' => 'start']) }}"
                            @if($isRunning) disabled @endif>
                        <i class="fa-solid fa-play d-block fs-4 mb-1"></i> تشغيل
                    </button>
                </div>
                <div class="col-6 col-md">
                    <button type="button" class="btn btn-warning w-100 vm-action-btn js-vm-control rounded-4 text-dark"
                            data-action="shutdown"
                            data-url="{{ route('vm.control', ['vmid' => $vmid, 'action' => 'shutdown']) }}"
                            @unless($isRunning) disabled @endunless>
                        <i class="fa-solid fa-power-off d-block fs-4 mb-1"></i> إيقاف نظيف
                    </button>
                </div>
                <div class="col-6 col-md">
                    <button type="button" class="btn btn-danger w-100 vm-action-btn js-vm-control rounded-4"
                            data-action="stop"
                            data-url="{{ route('vm.control', ['vmid' => $vmid, 'action' => 'stop']) }}"
                            @unless($isRunning) disabled @endunless>
                        <i class="fa-solid fa-stop d-block fs-4 mb-1"></i> إيقاف فوري
                    </button>
                </div>
                <div class="col-6 col-md">
                    <button type="button" class="btn btn-primary w-100 vm-action-btn js-vm-control rounded-4"
                            data-action="reboot"
                            data-url="{{ route('vm.control', ['vmid' => $vmid, 'action' => 'reboot']) }}"
                            @unless($isRunning) disabled @endunless>
                        <i class="fa-solid fa-rotate-right d-block fs-4 mb-1"></i> إعادة تشغيل
                    </button>
                </div>
                <div class="col-6 col-md">
                    <button type="button" class="btn btn-dark w-100 vm-action-btn js-open-console rounded-4"
                            data-bs-toggle="modal" data-bs-target="#vmConsoleModal"
                            data-vm-name="{{ $vmName }}"
                            @unless($isRunning) disabled @endunless>
                        <i class="fa-solid fa-terminal d-block fs-4 mb-1"></i> كونسول
                    </button>
                </div>
            </div>
            <input type="hidden" name="node" id="vmControlNode" value="{{ $node }}">
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- مراقبة الموارد Chart.js --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <h2 class="h6 mb-3">مراقبة الموارد (محدّث تلقائيًا)</h2>
                    <div class="row g-4 text-center">
                        <div class="col-md-4">
                            <p class="vm-metric-label mb-1">المعالج</p>
                            <div class="vm-chart-wrap">
                                <canvas id="chartCpu" aria-label="استخدام المعالج"></canvas>
                            </div>
                            <p class="small text-muted mb-0" id="metricCpuText">{{ $metrics['cpu_percent'] }}%</p>
                        </div>
                        <div class="col-md-4">
                            <p class="vm-metric-label mb-1">الذاكرة</p>
                            <div class="vm-chart-wrap">
                                <canvas id="chartRam" aria-label="استخدام الذاكرة"></canvas>
                            </div>
                            <p class="small text-muted mb-0" id="metricRamText">
                                {{ $metrics['mem_formatted'] }} / {{ $metrics['maxmem_formatted'] }}
                            </p>
                        </div>
                        <div class="col-md-4">
                            <p class="vm-metric-label mb-1">القرص</p>
                            <div class="vm-chart-wrap">
                                <canvas id="chartDisk" aria-label="استخدام القرص"></canvas>
                            </div>
                            <p class="small text-muted mb-0" id="metricDiskText">
                                {{ $metrics['disk_formatted'] }} / {{ $metrics['maxdisk_formatted'] }}
                            </p>
                        </div>
                    </div>
                    <p class="small text-muted mt-3 mb-0" id="metricsPollHint"></p>
                </div>
            </div>
        </div>

        {{-- شبكة --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <h2 class="h6 mb-3">عناوين IP (وكيل الضيف)</h2>
                    @if(empty($networkIps))
                        <p class="text-muted small mb-0">لا تتوفر عناوين من وكيل الضيف أو الجهاز متوقف.</p>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach($networkIps as $ip)
                                <li class="list-group-item px-0 d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-network-wired text-primary"></i>
                                    <code class="mb-0">{{ $ip }}</code>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- مواصفات العتاد --}}
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
            <h2 class="h6 mb-3">مواصفات العتاد</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <tbody>
                        <tr>
                            <th class="w-25 text-muted small">الأنوية</th>
                            <td>{{ $hardware['cores'] }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted small">الذاكرة</th>
                            <td>{{ $hardware['memory_formatted'] }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted small">نظام التشغيل (نوع QEMU)</th>
                            <td><code>{{ $hardware['ostype'] }}</code></td>
                        </tr>
                        <tr>
                            <th class="text-muted small">MAC</th>
                            <td><code>{{ $hardware['mac'] }}</code></td>
                        </tr>
                        <tr>
                            <th class="text-muted small">الجسر</th>
                            <td>{{ $hardware['bridge'] }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted small">واجهة الشبكة</th>
                            <td>{{ $hardware['net_interface'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- مودال كونسول --}}
    <div class="modal fade" id="vmConsoleModal" tabindex="-1" aria-labelledby="vmConsoleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header border-secondary">
                    <h2 class="modal-title fs-6" id="vmConsoleModalLabel">كونسول — <span id="vmConsoleName">—</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body font-monospace small" style="min-height:60vh;">
                    <p class="text-secondary mb-2">$ ssh user@{{ $vmName }}</p>
                    <p class="text-success">Connected to VM — serial / SPICE يُفتح من Proxmox عادةً من لوحة الإدارة.</p>
                    <p class="text-light mt-3">هذه نافذة معاينة؛ للوصول الكامل استخدم واجهة Proxmox أو VNC/SPICE.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Toast --}}
    <div class="toast-container position-fixed bottom-0 start-0 p-3" style="z-index: 1090;">
        <div id="vmToast" class="toast align-items-center text-bg-dark border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="vmToastBody"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="إغلاق"></button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
(function () {
    'use strict';

    var metricsUrl = @json($metricsUrl ?? '');
    var initial = {
        cpu: {{ (int) ($metrics['cpu_percent'] ?? 0) }},
        ram: {{ (int) ($metrics['ram_percent'] ?? 0) }},
        disk: {{ (int) ($metrics['disk_percent'] ?? 0) }}
    };

    function doughnutConfig(label, value) {
        var rest = Math.max(0, 100 - value);
        return {
            type: 'doughnut',
            data: {
                labels: [label, 'متبقي'],
                datasets: [{
                    data: [value, rest],
                    backgroundColor: ['#0d6efd', '#e2e8f0'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ctx.label + ': ' + ctx.parsed + '%';
                            }
                        }
                    }
                }
            }
        };
    }

    var elCpu = document.getElementById('chartCpu');
    var elRam = document.getElementById('chartRam');
    var elDisk = document.getElementById('chartDisk');
    var chartCpu = elCpu ? new Chart(elCpu, doughnutConfig('CPU', initial.cpu)) : null;
    var chartRam = elRam ? new Chart(elRam, doughnutConfig('RAM', initial.ram)) : null;
    var chartDisk = elDisk ? new Chart(elDisk, doughnutConfig('Disk', initial.disk)) : null;

    function updateCharts(d) {
        if (!chartCpu || !chartRam || !chartDisk) return;
        var c = Math.min(100, Math.max(0, parseInt(d.cpu_percent, 10) || 0));
        var r = Math.min(100, Math.max(0, parseInt(d.ram_percent, 10) || 0));
        var di = Math.min(100, Math.max(0, parseInt(d.disk_percent, 10) || 0));
        chartCpu.data.datasets[0].data = [c, Math.max(0, 100 - c)];
        chartRam.data.datasets[0].data = [r, Math.max(0, 100 - r)];
        chartDisk.data.datasets[0].data = [di, Math.max(0, 100 - di)];
        chartCpu.update();
        chartRam.update();
        chartDisk.update();
        var tCpu = document.getElementById('metricCpuText');
        var tRam = document.getElementById('metricRamText');
        var tDisk = document.getElementById('metricDiskText');
        if (tCpu) tCpu.textContent = c + '%';
        if (tRam && d.mem_formatted && d.maxmem_formatted) tRam.textContent = d.mem_formatted + ' / ' + d.maxmem_formatted;
        if (tDisk && d.disk_formatted && d.maxdisk_formatted) tDisk.textContent = d.disk_formatted + ' / ' + d.maxdisk_formatted;
    }

    if (metricsUrl) {
        setInterval(function () {
            fetch(metricsUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data && data.ok) updateCharts(data);
                })
                .catch(function () {});
        }, 5000);
    }

    var token = document.querySelector('meta[name="csrf-token"]');
    token = token ? token.getAttribute('content') : '';

    function showToast(message, isError) {
        var el = document.getElementById('vmToast');
        var body = document.getElementById('vmToastBody');
        if (!el || !body) return;
        el.classList.remove('text-bg-success', 'text-bg-danger', 'text-bg-dark');
        el.classList.add(isError ? 'text-bg-danger' : 'text-bg-success');
        body.textContent = message;
        var t = bootstrap.Toast.getOrCreateInstance(el, { delay: 4500 });
        t.show();
    }

    document.querySelectorAll('.js-vm-control').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-url');
            var nodeInput = document.getElementById('vmControlNode');
            var node = nodeInput ? nodeInput.value : '';
            if (!url) return;
            btn.disabled = true;
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token
                },
                credentials: 'same-origin',
                body: JSON.stringify({ node: node })
            })
                .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
                .then(function (r) {
                    if (r.ok && r.data.success) {
                        showToast(r.data.message, false);
                        setTimeout(function () { window.location.reload(); }, 1200);
                    } else {
                        showToast((r.data && r.data.message) ? r.data.message : 'فشل التنفيذ', true);
                    }
                })
                .catch(function () { showToast('خطأ في الاتصال', true); })
                .finally(function () { btn.disabled = false; });
        });
    });

    var consoleModal = document.getElementById('vmConsoleModal');
    if (consoleModal) {
        consoleModal.addEventListener('show.bs.modal', function (event) {
            var b = event.relatedTarget;
            var n = document.getElementById('vmConsoleName');
            if (b && n) n.textContent = b.getAttribute('data-vm-name') || 'VM';
        });
    }
})();
</script>
@endpush
