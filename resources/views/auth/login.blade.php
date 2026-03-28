{{--
    صفحة تسجيل الدخول — تصميم بسيط وبطاقة مركزة
    يتوقع من الـ Controller: $errors، session('status')
--}}
@extends('layouts.app', ['layoutWithSidebar' => false, 'pageTitle' => 'تسجيل الدخول'])

@section('content')
    <div class="py-5 bg-light min-vh-100 d-flex align-items-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-5 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 p-md-5">
                            <div class="text-center mb-4">
                                <span class="rounded-3 bg-primary text-white d-inline-flex align-items-center justify-content-center mb-2"
                                      style="width:48px;height:48px;">
                                    <i class="fa-solid fa-cloud-bolt"></i>
                                </span>
                                <h1 class="h4 fw-bold">تسجيل الدخول</h1>
                                <p class="text-muted small mb-0">أدخل بياناتك للوصول إلى لوحة التحكم</p>
                            </div>

                            @if(session('status'))
                                <div class="alert alert-success small">{{ session('status') }}</div>
                            @endif

                            {{-- نموذج مع التحقق Bootstrap 5 (needs-validation) --}}
                            <form method="POST" action="{{ route('login.perform') }}" class="needs-validation" novalidate>
                                @csrf
                                <div class="mb-3">
                                    <label for="email" class="form-label">البريد الإلكتروني</label>
                                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                                           class="form-control @error('email') is-invalid @enderror" required autocomplete="username">
                                    @error('email')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">كلمة المرور</label>
                                    <input type="password" name="password" id="password"
                                           class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                                    @error('password')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-4 form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">تذكرني</label>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 rounded-pill py-2">دخول</button>
                            </form>

                            <p class="text-center text-muted small mt-4 mb-0">
                                ليس لديك حساب؟
                                <a href="{{ route('register') }}" class="fw-semibold">إنشاء حساب</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
