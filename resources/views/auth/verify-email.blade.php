{{--
    تنبيه تأكيد البريد — Zero Down Network
    يتطلب خط Cairo، ثيم Electric Blue، ودعم RTL
--}}
@extends('layouts.app', ['layoutWithSidebar' => false, 'pageTitle' => 'تأكيد البريد الإلكتروني'])

@section('extra_styles')
    <style>
        .zdn-verify-page {
            --zdn-electric: #0091ea;
            --zdn-electric-deep: #0064b7;
            --zdn-electric-glow: rgba(0, 145, 234, 0.35);
            min-height: calc(100vh - var(--zdn-navbar-height));
            background: linear-gradient(160deg, #e8f4fc 0%, #f0f7ff 45%, #e3f2fd 100%);
        }

        .zdn-verify-card {
            border: 1px solid rgba(0, 145, 234, 0.2);
            border-radius: 1rem;
            box-shadow:
                0 0.25rem 1.5rem var(--zdn-electric-glow),
                0 0.5rem 2rem rgba(0, 100, 183, 0.08);
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(10px);
        }

        .zdn-verify-icon {
            width: 64px;
            height: 64px;
            border-radius: 1rem;
            background: linear-gradient(135deg, var(--zdn-electric) 0%, var(--zdn-electric-deep) 100%);
            color: #fff;
            font-size: 1.75rem;
            box-shadow: 0 0.5rem 1.25rem var(--zdn-electric-glow);
        }

        .zdn-verify-title {
            color: var(--zdn-electric-deep);
        }

        .zdn-btn-electric {
            --bs-btn-bg: var(--zdn-electric);
            --bs-btn-border-color: var(--zdn-electric);
            --bs-btn-hover-bg: var(--zdn-electric-deep);
            --bs-btn-hover-border-color: var(--zdn-electric-deep);
            --bs-btn-active-bg: var(--zdn-electric-deep);
            --bs-btn-active-border-color: var(--zdn-electric-deep);
            font-weight: 600;
        }
    </style>
@endsection

@section('content')
    <div class="zdn-verify-page py-5 d-flex align-items-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-7 col-lg-5">
                    <div class="zdn-verify-card p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="zdn-verify-icon d-inline-flex align-items-center justify-content-center mb-3">
                                <i class="fa-solid fa-envelope-circle-check" aria-hidden="true"></i>
                            </div>
                            <h1 class="h4 fw-bold zdn-verify-title mb-2">تأكيد البريد الإلكتروني</h1>
                            <p class="text-muted mb-0 lh-lg">
                                يرجى تأكيد بريدك الإلكتروني لتتمكن من الوصول لخدماتنا السحابية
                            </p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success small mb-4" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif

                        <p class="text-secondary small text-center mb-4">
                            أرسلنا رابط التحقق إلى
                            <strong class="text-dark" dir="ltr">{{ auth()->user()->email }}</strong>
                        </p>

                        <form method="POST" action="{{ route('verification.send') }}" class="d-grid gap-2">
                            @csrf
                            <button type="submit" class="btn btn-primary zdn-btn-electric rounded-pill py-2">
                                <i class="fa-solid fa-paper-plane ms-2" aria-hidden="true"></i>
                                إعادة إرسال رابط التحقق
                            </button>
                        </form>

                        <form method="POST" action="{{ route('logout') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-link text-decoration-none text-muted w-100 small">
                                تسجيل الخروج
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
