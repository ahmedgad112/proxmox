{{--
    سجلات النظام — أحداث وإجراءات حديثة
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'السجلات'])

@section('content')
    @php
        $logs = $logs ?? [
            ['time' => '2026-03-27 14:32', 'level' => 'info', 'message' => 'قام المستخدم إبراهيم بإنشاء الجهاز الافتراضي 101'],
            ['time' => '2026-03-27 14:10', 'level' => 'warn', 'message' => 'تنبيه: ارتفاع استخدام CPU على العقدة pve-01'],
            ['time' => '2026-03-27 13:55', 'level' => 'info', 'message' => 'اكتمال النسخ الاحتياطي التلقائي للمجلد rbd-data'],
            ['time' => '2026-03-27 12:20', 'level' => 'error', 'message' => 'فشل محاولة إيقاف تشغيل VMID 205 — مهلة زمنية'],
            ['time' => '2026-03-27 09:00', 'level' => 'info', 'message' => 'تسجيل دخول المدير من عنوان IP جديد'],
        ];
        $levelBadge = [
            'info' => 'bg-primary-subtle text-primary',
            'warn' => 'bg-warning-subtle text-warning',
            'error' => 'bg-danger-subtle text-danger',
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">سجلات النظام</h1>
            <p class="text-muted small mb-0">أحدث الإجراءات والتنبيهات</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 180px;">الوقت</th>
                        <th style="width: 100px;">المستوى</th>
                        <th>الرسالة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        @php $lb = $levelBadge[$log['level']] ?? 'bg-secondary-subtle text-secondary'; @endphp
                        <tr>
                            <td class="small text-muted text-nowrap" dir="ltr">{{ $log['time'] }}</td>
                            <td><span class="badge {{ $lb }}">{{ strtoupper($log['level']) }}</span></td>
                            <td>{{ $log['message'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
