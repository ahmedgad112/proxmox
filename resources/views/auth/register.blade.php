{{--
    صفحة التسجيل — حقول: الاسم، البريد، الهاتف (إلزامي)، كلمة المرور
    التحقق عبر Bootstrap + رسائل @error من Laravel
--}}
@extends('layouts.app', ['layoutWithSidebar' => false, 'pageTitle' => 'إنشاء حساب'])

@section('content')
    <div class="py-5 bg-light min-vh-100 d-flex align-items-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 p-md-5">
                            <div class="text-center mb-4">
                                <h1 class="h4 fw-bold">إنشاء حساب جديد</h1>
                                <p class="text-muted small mb-0">الهاتف مطلوب للتحقق والدعم الفني</p>
                            </div>

                            <form method="POST" action="{{ route('register.perform') }}" class="needs-validation" novalidate>
                                @csrf
                                <div class="mb-3">
                                    <label for="name" class="form-label">الاسم الكامل</label>
                                    <input type="text" name="name" id="name" value="{{ old('name') }}"
                                           class="form-control @error('name') is-invalid @enderror" required minlength="2">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @else
                                        <div class="invalid-feedback">يرجى إدخال الاسم.</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">البريد الإلكتروني</label>
                                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                                           class="form-control @error('email') is-invalid @enderror" required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @else
                                        <div class="invalid-feedback">بريد غير صالح.</div>
                                    @enderror
                                </div>
                                {{-- حقل الهاتف إلزامي حسب متطلبات المنتج --}}
                                <div class="mb-3">
                                    <label for="phone" class="form-label">رقم الجوال <span class="text-danger">*</span></label>
                                    <div class="input-group has-validation">
                                        <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                                        <input type="tel" name="phone" id="phone" value="{{ old('phone') }}"
                                               class="form-control @error('phone') is-invalid @enderror"
                                               required pattern="^[0-9+\s\-]{8,}$"
                                               placeholder="مثال: 9665xxxxxxxx">
                                        @error('phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @else
                                            <div class="invalid-feedback">يرجى إدخال رقم جوال صالح.</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="password" class="form-label">كلمة المرور</label>
                                    <input type="password" name="password" id="password"
                                           class="form-control @error('password') is-invalid @enderror" required minlength="8">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @else
                                        <div class="invalid-feedback">ثمانية أحرف على الأقل.</div>
                                    @enderror
                                </div>
                                <button type="submit" class="btn btn-primary w-100 rounded-pill py-2">تسجيل</button>
                            </form>

                            <p class="text-center text-muted small mt-4 mb-0">
                                لديك حساب؟
                                <a href="{{ route('login') }}" class="fw-semibold">تسجيل الدخول</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
