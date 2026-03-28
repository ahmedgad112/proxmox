{{--
    إدارة المستخدمين — جدول مع هاتف، دور، عدد VMs، إجراءات
    المتغيرات: $users من الـ Controller
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'المستخدمين'])

@section('content')
    @php
        $users = $users ?? [
            ['id' => 1, 'name' => 'أحمد', 'phone' => '+9647701234567', 'email' => 'ahmad@example.com', 'role' => 'admin', 'vm_count' => 2],
            ['id' => 2, 'name' => 'سارة', 'phone' => '+9647809876543', 'email' => 'sara@example.com', 'role' => 'user', 'vm_count' => 5],
            ['id' => 3, 'name' => 'خالد', 'phone' => '+9647501112233', 'email' => 'khaled@example.com', 'role' => 'user', 'vm_count' => 1],
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">المستخدمين</h1>
            <p class="text-muted small mb-0">إدارة الحسابات والأدوار والموارد</p>
        </div>
        <button type="button" class="btn btn-primary rounded-pill" disabled>
            <i class="fa-solid fa-user-plus ms-1"></i> مستخدم جديد
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>الاسم</th>
                        <th>الجوال</th>
                        <th>البريد</th>
                        <th>الدور</th>
                        <th>عدد الـ VMs</th>
                        <th class="text-end">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td class="fw-semibold">{{ $u['name'] }}</td>
                            <td dir="ltr" class="small">{{ $u['phone'] ?? '—' }}</td>
                            <td class="small">{{ $u['email'] }}</td>
                            <td>
                                @if(($u['role'] ?? 'user') === 'admin')
                                    <span class="badge bg-primary">مدير</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">مستخدم</span>
                                @endif
                            </td>
                            <td>{{ $u['vm_count'] ?? 0 }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm flex-wrap">
                                    <button type="button" class="btn btn-outline-primary" title="تعديل الدور">
                                        <i class="fa-solid fa-user-gear"></i> الدور
                                    </button>
                                    <button type="button" class="btn btn-outline-warning" title="تعليق الحساب">
                                        <i class="fa-solid fa-ban"></i> تعليق
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" title="عرض موارد المستخدم">
                                        <i class="fa-solid fa-chart-column"></i> الموارد
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
