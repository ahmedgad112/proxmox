{{--
    جميع الـ VMs — قائمة شاملة مع المالك والعقدة
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'جميع الأجهزة الافتراضية'])

@section('content')
    @if(session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif
    @if(!empty($syncPendingMessage))
        <div class="alert alert-info" role="alert">{{ $syncPendingMessage }}</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">جميع الأجهزة الافتراضية</h1>
            <p class="text-muted small mb-0">قائمة من قاعدة البيانات المحلية (مزامنة مع Proxmox)</p>
        </div>
        <form action="{{ route('admin.vms.sync') }}" method="post" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-primary rounded-pill px-3">
                <i class="fa-solid fa-rotate ms-1"></i> مزامنة الآن
            </button>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>VMID</th>
                        <th>الاسم</th>
                        <th>النوع</th>
                        <th>اسم المالك</th>
                        <th>العقدة</th>
                        <th>الحالة</th>
                        <th class="text-end">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allVms as $vm)
                        <tr>
                            <td><code>{{ $vm['vmid'] }}</code></td>
                            <td class="fw-semibold">{{ $vm['name'] }}</td>
                            <td><span class="badge bg-info-subtle text-info">{{ $vm['type'] ?? '—' }}</span></td>
                            <td>{{ $vm['owner'] }}</td>
                            <td>{{ $vm['node'] }}</td>
                            <td>
                                @if(($vm['status'] ?? '') === 'running')
                                    <span class="badge bg-success-subtle text-success">يعمل</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">متوقف</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary">تفاصيل</button>
                            </td>
                        </tr>
                    @empty
                        @if(empty($syncPendingMessage ?? null))
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">لا توجد أجهزة مسجّلة بعد. استخدم «مزامنة الآن» لجلبها من Proxmox.</td>
                            </tr>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
