{{--
    التخطيط الرئيسي — Zero Down Network
    يتضمن: الهيد، خطوط Cairo، Bootstrap 5 RTL، أيقونات Font Awesome، شريط علوي، شريط جانبي اختياري، تذييل، وسكربتات عامة.
    المتغيرات الاختيارية من الـ Controller أو من @extends:
    - $layoutWithSidebar: true لعرض الشريط الجانبي (لوحات المستخدم/المدير)
    - $sidebarRole: 'admin' | 'user' (افتراضيًا من مستخدم مسجّل الدخول)
    - $pageTitle: عنوان الصفحة في <title>
--}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Zero Down Network' }} | Zero Down Network</title>

    {{-- خط Cairo من Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 RTL --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet" crossorigin="anonymous">

    {{-- Font Awesome 6 --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
          crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        :root {
            --zdn-primary: #0d6efd;
            --zdn-bg-soft: #f4f6f9;
            --zdn-success: #198754;
            --zdn-danger: #dc3545;
            --zdn-glass: rgba(255, 255, 255, 0.72);
            --zdn-navbar-height: 64px;
        }

        body {
            font-family: 'Cairo', system-ui, sans-serif;
            background-color: var(--zdn-bg-soft);
            min-height: 100vh;
            padding-top: var(--zdn-navbar-height);
        }

        /* شريط تنقل ثابت */
        .zdn-navbar {
            min-height: var(--zdn-navbar-height);
            box-shadow: 0 0.125rem 0.5rem rgba(13, 110, 253, 0.08);
        }

        /* الشريط الجانبي */
        .zdn-sidebar {
            min-height: calc(100vh - var(--zdn-navbar-height));
            background: #fff;
            border-inline-end: 1px solid rgba(0, 0, 0, 0.06);
        }

        .zdn-sidebar .nav-link {
            border-radius: 0.5rem;
            margin-bottom: 0.25rem;
            color: #334155;
        }

        .zdn-sidebar .nav-link:hover,
        .zdn-sidebar .nav-link.active {
            background: rgba(13, 110, 253, 0.1);
            color: var(--zdn-primary);
        }

        /* تأثير زجاجي للملخص في البناء */
        .zdn-glass-card {
            background: var(--zdn-glass);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 0.5rem 1.5rem rgba(13, 110, 253, 0.12);
        }

        /* نقطة حالة نابضة */
        @keyframes zdn-pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.92); }
        }

        .zdn-status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }

        .zdn-status-dot--live {
            background: var(--zdn-success);
            animation: zdn-pulse 1.6s ease-in-out infinite;
        }

        .zdn-status-dot--off {
            background: #94a3b8;
        }

        /* مودال الكونسول بملء الشاشة */
        .modal-fullscreen .modal-body {
            background: #0f172a;
            color: #e2e8f0;
            font-family: ui-monospace, monospace;
        }

        @yield('extra_styles')
    </style>
</head>
<body class="d-flex flex-column">

    @include('partials.navbar')

    <div class="container-fluid flex-grow-1 px-0">
        <div class="row g-0">
            @if($layoutWithSidebar ?? false)
                {{-- عمود الشريط الجانبي — يظهر في لوحات التحكم فقط --}}
                <aside class="col-lg-3 col-xl-2 zdn-sidebar py-3 px-2">
                    @include('partials.sidebar')
                </aside>
                <main class="col-lg-9 col-xl-10 py-4 px-3 px-lg-4">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
                        </div>
                    @endif
                    @yield('content')
                </main>
            @else
                <main class="col-12">
                    @yield('content')
                </main>
            @endif
        </div>
    </div>

    {{-- تذييل الصفحة — موحّد لجميع الأنماط --}}
    @include('partials.footer')

    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

    @if(session('toast_success'))
        <div class="toast-container position-fixed bottom-0 start-0 p-3" style="z-index: 1090;">
            <div id="zdnGlobalToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="polite" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">{{ session('toast_success') }}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="إغلاق"></button>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.getElementById('zdnGlobalToast');
                if (el && typeof bootstrap !== 'undefined') {
                    bootstrap.Toast.getOrCreateInstance(el, { delay: 8000 }).show();
                }
            });
        </script>
    @endif

    {{--
        سكربتات عامة:
        - تفعيل التحقق من النماذج (Bootstrap 5)
        - تهيئة أي مودال أو سلوك مشترك
    --}}
    <script>
        (function () {
            'use strict';
            // تفعيل التحقق من جميع النماذج التي تحمل needs-validation
            var forms = document.querySelectorAll('.needs-validation');
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
