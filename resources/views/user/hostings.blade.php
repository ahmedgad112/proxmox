{{--
    الاستضافات — من جدول web_hostings للمستخدم الحالي
    المتغيرات: $hostings
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'الاستضافات'])

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">الاستضافات</h1>
            <p class="text-muted small mb-0">مواقعك المستضافة على البنية التحتية</p>
        </div>
    </div>

    @if($hostings->isEmpty())
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5">
                <p class="text-muted mb-3">لا توجد استضافات ويب مسجّلة لحسابك بعد.</p>
                <a href="{{ route('builder') }}" class="btn btn-primary rounded-pill">
                    <i class="fa-solid fa-wand-magic-sparkles ms-1"></i> طلب خدمة من المنشئ
                </a>
            </div>
        </div>
    @else
    <div class="row g-3">
        @foreach($hostings as $s)
            @php
                $typeKey = $s['type'] ?? 'php';
                $iconClass = match ($typeKey) {
                    'nodejs' => 'fa-brands fa-node-js',
                    'static' => 'fa-solid fa-file-code',
                    'wordpress' => 'fa-brands fa-wordpress',
                    default => 'fa-brands fa-php',
                };
            @endphp
            <div class="col-sm-6 col-xl-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                                <i class="{{ $iconClass }} fs-4"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <h2 class="h6 mb-0 text-truncate" dir="ltr">{{ $s['domain'] }}</h2>
                                <span class="small text-muted">نوع الاستضافة: {{ $s['type_label'] }}</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            @if(($s['status'] ?? '') === 'active')
                                <span class="badge bg-success-subtle text-success">نشط</span>
                            @elseif(($s['status'] ?? '') === 'suspended')
                                <span class="badge bg-warning-subtle text-warning">معلّق</span>
                            @elseif(($s['status'] ?? '') === 'pending')
                                <span class="badge bg-info-subtle text-info">قيد التفعيل</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">{{ $s['status'] }}</span>
                            @endif
                        </div>
                        <div class="mt-auto pt-2">
                            <a href="#" class="btn btn-outline-primary btn-sm w-100 rounded-pill" onclick="return false;" title="قريبًا">
                                <i class="fa-solid fa-folder-open ms-1"></i> مدير الملفات
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif
@endsection
