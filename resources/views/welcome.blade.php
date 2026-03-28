{{--
    الصفحة الرئيسية — Zero Down Network
    أقسام: Hero، من نحن، خدماتنا (بطاقات أسعار)، استضافة المواقع (4 بطاقات)، تذييل من التخطيط
--}}
@extends('layouts.app', ['layoutWithSidebar' => false, 'pageTitle' => 'الرئيسية'])

@section('content')
    {{-- قسم Hero مع SVG توضيحي --}}
    <section class="bg-white border-bottom py-5">
        <div class="container py-lg-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-6 order-2 order-lg-1 text-center text-lg-start">
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-3">بنية سحابية عالية التوفر</span>
                    <h1 class="display-5 fw-bold text-dark mb-3">Zero Down Network</h1>
                    <p class="lead text-muted mb-4">
                        أجهزة افتراضية، حاويات، وتخزين موحد — بتجربة مستخدم مألوفة من لوحات السحابة العالمية، مع دعم كامل للغة العربية واتجاه RTL.
                    </p>
                    <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start">
                        <a href="{{ route('builder') }}" class="btn btn-primary btn-lg rounded-pill px-4">
                            <i class="fa-solid fa-wand-magic-sparkles ms-2"></i> ابدأ الآن
                        </a>
                        <a href="#about" class="btn btn-outline-secondary btn-lg rounded-pill px-4">تعرّف علينا</a>
                    </div>
                </div>
                <div class="col-lg-6 order-1 order-lg-2">
                    {{-- SVG بسيط: سحابة + خوادم --}}
                    <svg viewBox="0 0 520 320" class="w-100" style="max-height:280px" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <defs>
                            <linearGradient id="g1" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#0d6efd" stop-opacity="0.25"/>
                                <stop offset="100%" stop-color="#0d6efd" stop-opacity="0.05"/>
                            </linearGradient>
                        </defs>
                        <rect x="20" y="40" width="480" height="240" rx="24" fill="url(#g1)" stroke="#0d6efd" stroke-opacity="0.2"/>
                        <rect x="60" y="90" width="120" height="140" rx="12" fill="#fff" stroke="#0d6efd" stroke-opacity="0.35"/>
                        <rect x="200" y="70" width="160" height="180" rx="14" fill="#fff" stroke="#198754" stroke-opacity="0.4"/>
                        <rect x="380" y="100" width="100" height="120" rx="10" fill="#fff" stroke="#6c757d" stroke-opacity="0.35"/>
                        <circle cx="120" cy="130" r="6" fill="#198754"/>
                        <circle cx="120" cy="150" r="6" fill="#94a3b8"/>
                        <text x="260" y="38" text-anchor="middle" font-family="Cairo, sans-serif" font-size="14" fill="#334155">شبكة موزعة — جاهزة للإنتاج</text>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    {{-- من نحن --}}
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <h2 class="fw-bold mb-3">من نحن</h2>
                    <p class="text-muted lh-lg">
                        نحن فريق يجمع بين تصميم المنتجات السحابية الحديثة وتشغيل بنية Proxmox وCeph بكفاءة.
                        هدفنا تقليل زمن التوقف إلى صفر من خلال التكرار، المراقبة، وواجهة عربية واضحة لإدارة مواردك.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- خدماتنا — VM / Container / Storage مع أسعار تجريبية --}}
    <section id="services" class="py-5 bg-white">
        <div class="container">
            <h2 class="fw-bold text-center mb-2">خدماتنا</h2>
            <p class="text-muted text-center mb-5">اختر ما يناسب عملك — أسعار تقريبية شهريًا</p>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm rounded-4">
                        <div class="card-body p-4">
                            <div class="text-primary mb-3"><i class="fa-solid fa-computer fa-2x"></i></div>
                            <h3 class="h5 fw-bold">أجهزة افتراضية (VM)</h3>
                            <p class="text-muted small">معالجات مخصصة، ذاكرة مرنة، وقرص NVMe — حسب الطلب.</p>
                            <p class="fs-4 fw-bold text-primary mb-0">من 49 <span class="fs-6 text-muted">ر.س / شهر</span></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm rounded-4 border border-primary border-2">
                        <div class="card-body p-4">
                            <span class="badge bg-success mb-2">الأكثر طلبًا</span>
                            <div class="text-primary mb-3"><i class="fa-solid fa-box fa-2x"></i></div>
                            <h3 class="h5 fw-bold">حاويات (LXC)</h3>
                            <p class="text-muted small">خفيفة وسريعة التشغيل — مثالية للتطبيقات والخدمات المصغّرة.</p>
                            <p class="fs-4 fw-bold text-primary mb-0">من 29 <span class="fs-6 text-muted">ر.س / شهر</span></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm rounded-4">
                        <div class="card-body p-4">
                            <div class="text-primary mb-3"><i class="fa-solid fa-database fa-2x"></i></div>
                            <h3 class="h5 fw-bold">تخزين (Ceph)</h3>
                            <p class="text-muted small">كتل موثوقة مع نسخ متعددة — SSD أو HDD حسب الحاجة.</p>
                            <p class="fs-4 fw-bold text-primary mb-0">من 15 <span class="fs-6 text-muted">ر.س / 100 ج.ب</span></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4">
                <a href="{{ route('builder') }}" class="btn btn-primary rounded-pill px-4">انتقل لمنشئ المواصفات</a>
            </div>
        </div>
    </section>

    {{-- استضافة المواقع — 4 بطاقات --}}
    <section id="hosting" class="py-5 bg-light">
        <div class="container">
            <h2 class="fw-bold text-center mb-2">استضافة المواقع</h2>
            <p class="text-muted text-center mb-5">حلول ويب متكاملة مع شهادات SSL ونسخ احتياطي</p>
            <div class="row g-4">
                @foreach([
                    ['title' => 'أساسي', 'desc' => 'موقع واحد، ترافيك مناسب للبداية', 'price' => '19', 'icon' => 'fa-globe'],
                    ['title' => 'أعمال', 'desc' => 'عدة مواقع وقواعد بيانات', 'price' => '49', 'icon' => 'fa-briefcase'],
                    ['title' => 'تجارة', 'desc' => 'متاجر WooCommerce وأداء أعلى', 'price' => '99', 'icon' => 'fa-cart-shopping'],
                    ['title' => 'مؤسسي', 'desc' => 'SLA مخصص ودعم أولوية', 'price' => 'اتصل بنا', 'icon' => 'fa-building'],
                ] as $host)
                    <div class="col-md-6 col-xl-3">
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
                            <div class="card-body p-4">
                                <i class="fa-solid {{ $host['icon'] }} fa-lg text-primary mb-3"></i>
                                <h3 class="h6 fw-bold">{{ $host['title'] }}</h3>
                                <p class="text-muted small mb-3">{{ $host['desc'] }}</p>
                                <p class="fw-bold text-dark mb-0">
                                    @if(is_numeric($host['price']))
                                        {{ $host['price'] }} <span class="fs-6 text-muted fw-normal">ر.س / شهر</span>
                                    @else
                                        {{ $host['price'] }}
                                    @endif
                                </p>
                            </div>
                            <div class="bg-primary bg-opacity-10 py-2 text-center small">
                                <a href="{{ route('register') }}" class="text-primary text-decoration-none fw-semibold">اطلب الآن</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
