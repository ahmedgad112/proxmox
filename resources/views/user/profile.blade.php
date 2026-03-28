{{--
    الملف الشخصي — تعديل البيانات وملخص إحصائي
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'الملف الشخصي'])

@section('content')
    @php
        $u = auth()->user();
        $accountAgeDays = $u->created_at ? $u->created_at->diffInDays(now()) : 0;
        $stats = $profileStats ?? ['vcpus' => 14, 'ram_gb' => 48, 'disk_gb' => 320];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">الملف الشخصي</h1>
            <p class="text-muted small mb-0">تحديث بيانات الحساب وكلمة المرور</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="h6 mb-4">البيانات الأساسية</h2>
                    <form class="needs-validation" novalidate action="#" method="post">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="name">الاسم الكامل</label>
                                <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $u->name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="email">البريد الإلكتروني</label>
                                <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $u->email) }}" required autocomplete="email">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="phone">رقم الجوال</label>
                                <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone', $u->phone ?? '') }}" dir="ltr" placeholder="+9647xxxxxxxx">
                            </div>
                        </div>

                        <hr class="my-4">

                        <h2 class="h6 mb-3">تحديث كلمة المرور</h2>
                        <p class="small text-muted">اترك الحقول فارغة إن لم ترغب بتغيير كلمة المرور.</p>
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label" for="current_password">كلمة المرور الحالية</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" autocomplete="current-password">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="password">كلمة المرور الجديدة</label>
                                <input type="password" class="form-control" id="password" name="password" autocomplete="new-password">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="password_confirmation">تأكيد كلمة المرور</label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary rounded-pill px-4">حفظ التغييرات</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body">
                    <h2 class="h6 mb-3">ملخص الحساب</h2>
                    <ul class="list-unstyled mb-0 small">
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">عمر الحساب</span>
                            <span class="fw-semibold">{{ $accountAgeDays }} يومًا</span>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">إجمالي vCPU المخصصة</span>
                            <span class="fw-semibold">{{ $stats['vcpus'] }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">إجمالي الرام (ج.ب)</span>
                            <span class="fw-semibold">{{ $stats['ram_gb'] }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2">
                            <span class="text-muted">إجمالي التخزين (ج.ب)</span>
                            <span class="fw-semibold">{{ $stats['disk_gb'] }}</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="card border-0 shadow-sm rounded-4 bg-primary-subtle">
                <div class="card-body small text-primary">
                    <i class="fa-solid fa-circle-info ms-1"></i>
                    البيانات المعروضة للموارد استنادًا إلى آخر مزامنة مع العنقود.
                </div>
            </div>
        </div>
    </div>
@endsection
