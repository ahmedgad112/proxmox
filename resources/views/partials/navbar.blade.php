{{--
    شريط التنقل العلوي الثابت
    RTL: الشعار يمينًا، روابط عامة، ثم قائمة المستخدم يسارًا (في الواجهة العربية يظهر الشعار على اليمين)
    المتغيرات: لا يشترط تمريرها — يستخدم auth() عند الحاجة
--}}
<nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top zdn-navbar border-bottom">
    <div class="container-fluid">
        {{-- الشعار والعلامة — في RTL يظهر أول عنصر على يمين الشاشة --}}
        <a class="navbar-brand fw-bold text-primary d-flex align-items-center gap-2" href="{{ url('/') }}">
            <span class="rounded-3 bg-primary text-white d-inline-flex align-items-center justify-content-center"
                  style="width:40px;height:40px;font-size:1.1rem;">
                <i class="fa-solid fa-cloud-bolt" aria-hidden="true"></i>
            </span>
            <span>Zero Down Network</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#zdnNavbar"
                aria-controls="zdnNavbar" aria-expanded="false" aria-label="قائمة التنقل">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="zdnNavbar">
            {{-- روابط الصفحة العامة (تظهر في الصفحة الرئيسية أو للزوار) --}}
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link" href="{{ url('/') }}#about">من نحن</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ url('/') }}#services">خدماتنا</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ url('/') }}#hosting">استضافة المواقع</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('builder') }}">بناء الخدمة</a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                @auth
                    {{-- قائمة المستخدم المنسدلة — على يسار الشريط في RTL --}}
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="zdnUserMenu"
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center"
                                  style="width:36px;height:36px;">
                                <i class="fa-solid fa-user"></i>
                            </span>
                            <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end text-end" aria-labelledby="zdnUserMenu">
                            @if(auth()->user()->role === 'admin')
                                <li>
                                    <a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                        <i class="fa-solid fa-gauge-high ms-2"></i> لوحة المدير
                                    </a>
                                </li>
                            @endif
                            <li>
                                <a class="dropdown-item" href="{{ route('user.dashboard') }}">
                                    <i class="fa-solid fa-table-columns ms-2"></i> لوحة التحكم
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="fa-solid fa-right-from-bracket ms-2"></i> تسجيل الخروج
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('login') }}">تسجيل الدخول</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm rounded-pill px-3" href="{{ route('register') }}">إنشاء حساب</a>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
