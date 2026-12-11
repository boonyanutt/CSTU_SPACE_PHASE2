
@extends('layouts.app')

@section('title', 'จัดตารางสอบและคณะกรรมการ | CSTU SPACE')

@push('styles')
<style>
    .page-header {
        background: white;
        border-radius: var(--border-radius);
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-light);
    }

    .page-header h2 {
        color: #2c3e50;
        font-weight: 700;
        font-size: 2rem;
        margin-bottom: 0.5rem;
    }

    .modern-card {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-light);
        margin-bottom: 2rem;
        overflow: hidden;
    }

    .modern-card-header {
        padding: 1.5rem;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-bottom: 2px solid #dee2e6;
    }

    .modern-card-header h4 {
        margin: 0;
        color: #2c3e50;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .modern-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1.5rem;
        border-radius: var(--border-radius);
        font-weight: 600;
        transition: var(--transition);
        border: none;
    }

    .modern-btn.btn-light {
        background: #f8f9fa;
        color: #2c3e50;
    }

    .modern-btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-medium);
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        border-radius: var(--border-radius);
        padding: 1.5rem;
        box-shadow: var(--shadow-light);
        transition: var(--transition);
        border-left: 4px solid;
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-medium);
    }

    .stat-card.primary { border-left-color: #667eea; }
    .stat-card.warning { border-left-color: #f6ad55; }
    .stat-card.success { border-left-color: #48bb78; }
    .stat-card.danger  { border-left-color: #fc5c7d; }

    .stat-card-icon {
        position: absolute;
        top: 50%;
        right: 1.5rem;
        transform: translateY(-50%);
        font-size: 4rem;
        opacity: 0.1;
    }

    .stat-card-title {
        font-size: 0.875rem;
        color: #718096;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
    }

    .stat-card-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: #2d3748;
        margin-bottom: 0;
    }

    .project-row {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 1px 4px rgba(0,0,0,.07);
        margin-bottom: .5rem;
        border-left: 4px solid transparent;
        transition: box-shadow .15s, transform .15s;
    }

    .project-row:hover {
        box-shadow: 0 3px 12px rgba(0,0,0,.11);
        transform: translateY(-1px);
    }

    .project-row.complete { border-left-color: #198754; }
    .project-row.partial  { border-left-color: #ffc107; }
    .project-row.empty    { border-left-color: #dc3545; }

    .badge-code {
        font-size: .75rem;
        font-family: monospace;
        background: #e8eeff;
        color: #3730a3;
        border-radius: 6px;
        padding: .2rem .5rem;
    }

    .badge-person {
        font-size: .72rem;
        padding: .2rem .5rem;
        border-radius: 20px;
        font-weight: 500;
    }

    .unscheduled-banner {
        background: linear-gradient(135deg,#fff5f5,#ffe4e4);
        border: 1.5px solid #fca5a5;
        border-radius: 12px;
        padding: .75rem 1.25rem;
        display: flex;
        align-items: center;
        gap: .6rem;
        color: #b91c1c;
        font-weight: 600;
    }

    .empty-state {
        padding: 3rem;
        text-align: center;
        color: #718096;
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.3;
    }

    /* เพิ่ม CSS สำหรับ Export */
    .export-panel {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-light);
        padding: 1.5rem;
        margin-bottom: 2rem;
        border-left: 4px solid #198754;
    }

    .exam-location {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .3rem .6rem;
        border-radius: 7px;
        background: #e7f5ff;
        color: #075985;
        font-size: .78rem;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
<div class="container">

    {{-- Page Header --}}
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="mb-1">
                    <i class="bi bi-calendar-check me-2"></i>
                    จัดตารางสอบและคณะกรรมการ
                </h2>
                <p class="mb-0 opacity-75">
                    กำหนดวันเวลาสอบ สถานที่สอบ และมอบหมายคณะกรรมการสอบโครงงาน
                </p>
            </div>

            <div class="d-flex gap-2 flex-wrap">

                {{-- Import CSV --}}
                <a href="{{ route('coordinator.schedules.import.form') }}"
                   class="btn modern-btn btn-primary">
                    <i class="bi bi-file-earmark-arrow-up"></i>
                    Import CSV
                </a>

                {{-- ใหม่: Export ทั้งหมด --}}
                <a href="{{ route('coordinator.schedules.export.all') }}"
                   class="btn modern-btn btn-success">
                    <i class="bi bi-file-earmark-spreadsheet"></i>
                    Export ทั้งหมด
                </a>

                {{-- กลับ Dashboard --}}
                <a href="{{ route('coordinator.dashboard') }}"
                   class="btn modern-btn btn-light">
                    <i class="bi bi-arrow-left"></i>
                    <span>กลับ Dashboard</span>
                </a>

            </div>
        </div>
    </div>

    {{-- Success / Warning --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i>
            {{ session('warning') }}
            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ใหม่: Export แยกตามอาจารย์ --}}
    <div class="export-panel">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-file-earmark-excel text-success fs-4"></i>
            <div>
                <h5 class="mb-1 fw-bold">Export ตารางสอบ</h5>
                <div class="text-muted small">
                    ดาวน์โหลดตารางสอบทั้งหมด หรือเลือกเฉพาะอาจารย์
                    เพื่อดูวัน เวลา สถานที่ และบทบาทในการสอบ
                </div>
            </div>
        </div>

        <div class="row g-3 align-items-end">
            <div class="col-md-8">
                <form action="{{ route('coordinator.schedules.export.lecturer') }}"
                      method="GET"
                      class="d-flex flex-wrap gap-2 align-items-end">

                    <div class="flex-grow-1">
                        <label class="form-label small fw-semibold">
                            เลือกอาจารย์
                        </label>

                        <select name="user_code"
                                class="form-select"
                                required>
                            <option value="">-- เลือกอาจารย์ --</option>

                            @foreach(($lecturers ?? collect()) as $lecturer)
                                <option value="{{ $lecturer->user_code }}">
                                    {{ $lecturer->firstname_user }}
                                    {{ $lecturer->lastname_user }}
                                    ({{ $lecturer->user_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-download me-1"></i>
                        Export รายอาจารย์
                    </button>
                </form>
            </div>

            <div class="col-md-4">
                <a href="{{ route('coordinator.schedules.export.all') }}"
                   class="btn btn-outline-success w-100">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i>
                    ดาวน์โหลดตารางสอบทั้งหมด
                </a>
            </div>
        </div>

        <div class="text-muted small mt-3">
            <i class="bi bi-info-circle me-1"></i>
            ไฟล์ CSV สามารถเปิดด้วย Excel ได้
            โดยแสดงข้อมูลวันสอบ เวลา โครงงาน อาจารย์ บทบาท และสถานที่สอบ
        </div>
    </div>

    {{-- Unscheduled banner --}}
    @if($withoutExam > 0 && !request()->hasAny(['search','has_exam','semester','year','course_code']))
        <div class="unscheduled-banner mb-4">
            <i class="bi bi-exclamation-circle-fill fs-5"></i>
            <span>
                ยังมี <strong>{{ $withoutExam }} โครงงาน</strong>
                ที่ยังไม่ได้กำหนดวันสอบ
            </span>
            <a href="{{ route('coordinator.schedules.index', ['has_exam' => '0']) }}"
               class="ms-auto btn btn-sm btn-danger">
                ดูรายการ <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    {{-- Stats --}}
    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-card-icon">
                <i class="bi bi-folder2"></i>
            </div>
            <div class="stat-card-title">โครงงานทั้งหมด</div>
            <div class="stat-card-value">{{ $totalCount }}</div>
        </div>

        <div class="stat-card success">
            <div class="stat-card-icon">
                <i class="bi bi-calendar-check"></i>
            </div>
            <div class="stat-card-title">กำหนดวันสอบแล้ว</div>
            <div class="stat-card-value">{{ $withExam }}</div>
        </div>

        <div class="stat-card danger">
            <div class="stat-card-icon">
                <i class="bi bi-calendar-x"></i>
            </div>
            <div class="stat-card-title">ยังไม่กำหนดวันสอบ</div>
            <div class="stat-card-value">{{ $withoutExam }}</div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="modern-card mb-4">
        <div class="modern-card-header">
            <h4><i class="bi bi-funnel"></i>ตัวกรอง</h4>
        </div>

        <div class="p-3">
            <form method="GET"
                  action="{{ route('coordinator.schedules.index') }}">

                <div class="row g-2 align-items-end">
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label fw-semibold small mb-1">
                            ค้นหา
                        </label>
                        <input type="text"
                               name="search"
                               class="form-control form-control-sm"
                               placeholder="รหัสโครงงาน, ชื่อโครงงาน..."
                               value="{{ request('search') }}">
                    </div>

                    <div class="col-sm-6 col-md-2">
                        <label class="form-label fw-semibold small mb-1">
                            วิชา
                        </label>
                        <select name="course_code"
                                class="form-select form-select-sm">
                            <option value="">ทั้งหมด</option>
                            <option value="CS303"
                                {{ request('course_code') === 'CS303' ? 'selected' : '' }}>
                                CS303
                            </option>
                            <option value="CS403"
                                {{ request('course_code') === 'CS403' ? 'selected' : '' }}>
                                CS403
                            </option>
                        </select>
                    </div>

                    <div class="col-sm-4 col-md-2">
                        <label class="form-label fw-semibold small mb-1">
                            ภาคเรียน
                        </label>
                        <select name="semester"
                                class="form-select form-select-sm">
                            <option value="">ทั้งหมด</option>
                            <option value="1"
                                {{ request('semester') == '1' ? 'selected' : '' }}>
                                เทอม 1
                            </option>
                            <option value="2"
                                {{ request('semester') == '2' ? 'selected' : '' }}>
                                เทอม 2
                            </option>
                        </select>
                    </div>

                    <div class="col-sm-4 col-md-2">
                        <label class="form-label fw-semibold small mb-1">
                            ปีการศึกษา
                        </label>
                        <select name="year"
                                class="form-select form-select-sm">
                            <option value="">ทั้งหมด</option>
                            @foreach($years as $y)
                                <option value="{{ $y }}"
                                    {{ request('year') == $y ? 'selected' : '' }}>
                                    {{ $y }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-sm-4 col-md-2">
                        <label class="form-label fw-semibold small mb-1">
                            วันสอบ
                        </label>
                        <select name="has_exam"
                                class="form-select form-select-sm">
                            <option value="">ทั้งหมด</option>
                            <option value="1"
                                {{ request('has_exam') === '1' ? 'selected' : '' }}>
                                กำหนดแล้ว
                            </option>
                            <option value="0"
                                {{ request('has_exam') === '0' ? 'selected' : '' }}>
                                ยังไม่กำหนด
                            </option>
                        </select>
                    </div>

                    <div class="col-md-1 d-flex gap-1">
                        <button type="submit"
                                class="btn btn-primary btn-sm flex-fill"
                                title="กรอง">
                            <i class="bi bi-funnel"></i>
                        </button>

                        <a href="{{ route('coordinator.schedules.index') }}"
                           class="btn btn-outline-secondary btn-sm flex-fill"
                           title="ล้าง">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Active filter badge --}}
    @if(request()->hasAny(['search','has_exam','semester','year','course_code']))
        <div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
            <small class="text-muted">กำลังกรอง:</small>

            @if(request('search'))
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    ค้นหา: "{{ request('search') }}"
                </span>
            @endif

            @if(request('course_code'))
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    {{ request('course_code') }}
                </span>
            @endif

            @if(request('semester'))
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                    เทอม {{ request('semester') }}
                </span>
            @endif

            @if(request('year'))
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                    ปี {{ request('year') }}
                </span>
            @endif

            @if(request('has_exam') !== null && request('has_exam') !== '')
                <span class="badge {{ request('has_exam') === '1'
                    ? 'bg-success-subtle text-success border border-success-subtle'
                    : 'bg-danger-subtle text-danger border border-danger-subtle' }}">
                    {{ request('has_exam') === '1'
                        ? 'กำหนดวันสอบแล้ว'
                        : 'ยังไม่กำหนด' }}
                </span>
            @endif

            <span class="text-muted small">
                — พบ {{ $totalCount }} โครงงาน
            </span>
        </div>
    @endif

    {{-- Projects list --}}
    @forelse($projects as $project)
        @php
            $hasExam = (bool) $project->exam_datetime;
            $hasAdvisor = (bool) $project->advisor_code;
            $hasCommittee = $project->committee1_code && $project->committee2_code;
            $isComplete = $hasExam && $hasAdvisor && $hasCommittee;

            $cardStatus = $isComplete
                ? 'complete'
                : ($hasExam || $hasAdvisor ? 'partial' : 'empty');

            $isToday = $hasExam && $project->exam_datetime->isToday();
            $isPast = $hasExam && $project->exam_datetime->isPast() && !$isToday;
            $isUpcoming = $hasExam && $project->exam_datetime->isFuture();
        @endphp

        <div class="project-row {{ $cardStatus }}">
            <div class="px-3 py-3">
                <div class="row align-items-center g-3">

                    {{-- Project info --}}
                    <div class="col-md-3">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <span class="badge-code">{{ $project->display_project_code }}</span>
                            <small class="text-muted">ID {{ $project->project_id }}</small>
                            @if($isComplete)
                                <span class="badge bg-success-subtle text-success border border-success-subtle"
                                      style="font-size:.68rem;">
                                    <i class="bi bi-check-circle-fill"></i>
                                    ครบ
                                </span>
                            @endif
                        </div>

                        <div class="fw-semibold text-dark small mb-1"
                             style="line-height:1.3">
                            {{ $project->project_name ?? 'ยังไม่ระบุชื่อ' }}
                        </div>

                        <div class="text-muted" style="font-size:.75rem;">
                            @foreach($project->group?->members ?? [] as $member)
                                {{ $member->student->firstname_std ?? '' }}
                                {{ $member->student->lastname_std ?? '' }}
                                @if(!$loop->last), @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Exam datetime --}}
                    <div class="col-md-2">
                        <div class="text-muted mb-1" style="font-size:.72rem;">
                            <i class="bi bi-clock me-1"></i>
                            วันเวลาสอบ
                        </div>

                        @if($project->exam_datetime)
                            <div class="fw-semibold text-success small">
                                {{ $project->exam_datetime->locale('th')->translatedFormat('j M') }}
                                {{ $project->exam_datetime->year + 543 }}
                            </div>

                            <div class="text-muted" style="font-size:.75rem;">
                                {{ $project->exam_datetime->format('H:i น.') }}
                            </div>

                            <div class="mt-1">
                                @if($isToday)
                                    <span class="badge"
                                          style="background:#ffc107;color:#212529;font-size:.68rem;">
                                        <i class="bi bi-star-fill me-1"></i>
                                        วันนี้
                                    </span>
                                @elseif($isPast)
                                    <span class="badge bg-secondary"
                                          style="font-size:.68rem;">
                                        สอบแล้ว
                                    </span>
                                @else
                                    <span class="badge bg-success"
                                          style="font-size:.68rem;">
                                        กำลังจะถึง
                                    </span>
                                @endif
                            </div>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle"
                                  style="font-size:.72rem;">
                                <i class="bi bi-x-circle me-1"></i>
                                ยังไม่กำหนด
                            </span>
                        @endif
                    </div>

                    {{-- ใหม่: Exam location --}}
                    <div class="col-md-2">
                        <div class="text-muted mb-1" style="font-size:.72rem;">
                            <i class="bi bi-geo-alt me-1"></i>
                            สถานที่สอบ
                        </div>

                        @if(!empty($project->exam_location))
                            <span class="exam-location">
                                <i class="bi bi-geo-alt-fill"></i>
                                {{ $project->exam_location }}
                            </span>
                        @else
                            <span class="text-muted small">
                                ยังไม่ระบุสถานที่
                            </span>
                        @endif
                    </div>

                    {{-- Committee --}}
                    <div class="col-md-3">
                        <div class="text-muted mb-1" style="font-size:.72rem;">
                            <i class="bi bi-people me-1"></i>
                            คณะกรรมการ
                        </div>

                        <div class="d-flex flex-wrap gap-1">
                            @if($project->advisor_code)
                                <span class="badge-person bg-primary-subtle text-primary border border-primary-subtle">
                                    <i class="bi bi-person-badge me-1"></i>
                                    {{ $project->advisor_code }}
                                </span>
                            @else
                                <span class="badge-person bg-danger-subtle text-danger border border-danger-subtle">
                                    <i class="bi bi-x-circle me-1"></i>
                                    ไม่มีที่ปรึกษา
                                </span>
                            @endif

                            @foreach([
                                $project->committee1_code,
                                $project->committee2_code,
                                $project->committee3_code
                            ] as $comm)
                                @if($comm)
                                    <span class="badge-person bg-success-subtle text-success border border-success-subtle">
                                        {{ $comm }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Action --}}
                    <div class="col-md-2 text-end">
                        <a href="{{ route('coordinator.schedules.edit', $project->project_id) }}"
                           class="btn btn-sm {{ $isComplete ? 'btn-outline-success' : 'btn-primary' }}">
                            <i class="bi bi-pencil me-1"></i>
                            {{ $isComplete ? 'แก้ไข' : 'กำหนด' }}
                        </a>
                    </div>

                </div>
            </div>
        </div>

    @empty
        <div class="modern-card">
            <div class="empty-state">
                <i class="bi bi-folder-x"></i>
                <p>ไม่พบข้อมูลโครงงาน</p>
            </div>
        </div>
    @endforelse

</div>
@endsection
