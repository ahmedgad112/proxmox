{{--
    الدعم الفني — تذاكر + مودال إنشاء تذكرة
--}}
@extends('layouts.app', ['layoutWithSidebar' => true, 'pageTitle' => 'الدعم الفني'])

@section('content')
    @php
        $tickets = $tickets ?? [
            ['id' => 'TK-1042', 'subject' => 'استفسار عن توسعة التخزين', 'status' => 'open', 'updated' => '2026-03-26'],
            ['id' => 'TK-1038', 'subject' => 'تعذّر الاتصال بالكونسول', 'status' => 'pending', 'updated' => '2026-03-24'],
            ['id' => 'TK-1001', 'subject' => 'طلب شهادة SSL', 'status' => 'closed', 'updated' => '2026-02-10'],
        ];
        $statusMap = [
            'open' => ['label' => 'مفتوحة', 'class' => 'bg-success-subtle text-success'],
            'pending' => ['label' => 'قيد المعالجة', 'class' => 'bg-warning-subtle text-warning'],
            'closed' => ['label' => 'مغلقة', 'class' => 'bg-secondary-subtle text-secondary'],
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-0">الدعم الفني</h1>
            <p class="text-muted small mb-0">تذاكر الدعم والتواصل مع الفريق</p>
        </div>
        <button type="button" class="btn btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#createTicketModal">
            <i class="fa-solid fa-plus ms-1"></i> تذكرة جديدة
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>رقم التذكرة</th>
                        <th>الموضوع</th>
                        <th>الحالة</th>
                        <th>آخر تحديث</th>
                        <th class="text-end">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $t)
                        @php $st = $statusMap[$t['status']] ?? $statusMap['open']; @endphp
                        <tr>
                            <td><code>{{ $t['id'] }}</code></td>
                            <td class="fw-semibold">{{ $t['subject'] }}</td>
                            <td><span class="badge {{ $st['class'] }}">{{ $st['label'] }}</span></td>
                            <td class="small text-muted">{{ $t['updated'] }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary">عرض</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="createTicketModal" tabindex="-1" aria-labelledby="createTicketModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5" id="createTicketModalLabel">إنشاء تذكرة دعم</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <form class="needs-validation" novalidate action="#" method="post">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="ticketSubject">الموضوع</label>
                            <input type="text" class="form-control" id="ticketSubject" name="subject" required maxlength="200" placeholder="مثال: مشكلة في الشبكة الخاصة بالجهاز الافتراضي">
                            <div class="invalid-feedback">يرجى إدخال موضوع واضح.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="ticketPriority">الأولوية</label>
                            <select class="form-select" id="ticketPriority" name="priority">
                                <option value="low">منخفضة</option>
                                <option value="normal" selected>عادية</option>
                                <option value="high">عالية</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="ticketBody">التفاصيل</label>
                            <textarea class="form-control" id="ticketBody" name="body" rows="5" required placeholder="صف المشكلة، الخطوات التي أدت إليها، وأي لقطات مفيدة."></textarea>
                            <div class="invalid-feedback">يرجى كتابة وصف للمشكلة.</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">إلغاء</button>
                            <button type="submit" class="btn btn-primary rounded-pill">إرسال التذكرة</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
