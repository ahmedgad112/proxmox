{{--
    التخزين — بطاقات من جدول storages للمستخدم الحالي
    المتغيرات: $storages
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'التخزين'])

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">التخزين</h1>
            <p class="text-muted small mb-0">أحجام الأقراص المخصصة لحسابك (Ceph / محلي)</p>
        </div>
        <button type="button" class="btn btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#requestStorageModal">
            <i class="fa-solid fa-hard-drive ms-1"></i> طلب توسعة تخزين
        </button>
    </div>

    @if($storages->isEmpty())
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5">
                <p class="text-muted mb-3">لا توجد وحدات تخزين مسجّلة لحسابك بعد.</p>
                <a href="{{ route('builder') }}" class="btn btn-primary rounded-pill">
                    <i class="fa-solid fa-wand-magic-sparkles ms-1"></i> طلب خدمة من المنشئ
                </a>
            </div>
        </div>
    @else
    <div class="row g-3">
        @foreach($storages as $vol)
            @php
                $pct = $vol['usage_pct'];
                $hasPct = $vol['has_usage'] && $pct !== null;
                $barPct = $hasPct ? $pct : 0;
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h2 class="h6 mb-1">{{ $vol['label'] }}</h2>
                                <span class="badge bg-primary-subtle text-primary">{{ $vol['type'] }}</span>
                            </div>
                            <i class="fa-solid fa-database text-primary opacity-75 fs-4"></i>
                        </div>
                        @if($vol['has_usage'] && $vol['used_gb'] !== null)
                            <p class="small text-muted mb-2">
                                المستخدم {{ number_format($vol['used_gb'], 0) }} ج.ب من أصل {{ number_format($vol['total_gb'], 0) }} ج.ب
                            </p>
                        @else
                            <p class="small text-muted mb-2">
                                المساحة المخصصة: {{ number_format($vol['total_gb'], 0) }} ج.ب
                                <span class="d-block mt-1">بيانات الاستخدام غير متوفرة بعد (ستُحدَّث عند المزامنة).</span>
                            </p>
                        @endif
                        <div class="progress" style="height: 10px;" role="progressbar" aria-valuenow="{{ $barPct }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar {{ $hasPct && $barPct > 85 ? 'bg-danger' : ($hasPct && $barPct > 65 ? 'bg-warning' : 'bg-primary') }}" style="width: {{ $barPct }}%"></div>
                        </div>
                        <p class="small text-end mt-1 mb-0 text-muted">
                            @if($hasPct)
                                {{ $pct }}%
                            @else
                                —
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif

    <div class="modal fade" id="requestStorageModal" tabindex="-1" aria-labelledby="requestStorageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5" id="requestStorageModalLabel">طلب توسعة تخزين</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <form class="needs-validation" novalidate action="#" method="post">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="reqSize">الحجم المطلوب (جيجابايت)</label>
                            <input type="number" class="form-control" id="reqSize" name="size_gb" min="10" step="10" value="50" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="reqNote">ملاحظات للفريق الفني</label>
                            <textarea class="form-control" id="reqNote" name="note" rows="3" placeholder="وصف مختصر للاستخدام المتوقع"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill">إرسال الطلب</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
