@extends('layouts.app')

@section('content')
<div class="container py-4">

    <a class="btn btn-outline-secondary mb-3" href="{{ route('menu') }}">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>กลับเมนูหลัก
    </a>

    <h3 class="mb-2">รายการที่ต้องพิจารณาการเปลี่ยนผ่าน CS403</h3>
    @foreach(['success' => 'success', 'error' => 'danger'] as $message => $style)
        @if(session($message))
            <div class="alert alert-{{ $style }}" role="status">{{ session($message) }}</div>
        @endif
    @endforeach
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    @if(auth('web')->user()?->isCoordinator() || auth('web')->user()?->isAdmin())
        <a class="btn btn-outline-primary mb-3" href="{{ route('coordinator.cs403.leave-requests.index') }}">
            คำขอออกจากกลุ่มและถอนรายวิชา (W)
            @if($pendingLeaveRequests > 0)
                <span class="badge bg-danger ms-2">รอพิจารณา {{ $pendingLeaveRequests }} รายการ</span>
            @endif
        </a>
    @endif

    <p class="text-muted">
        แสดงกลุ่มที่มีสมาชิกไม่ประสงค์ดำเนินโครงงานเดิมต่อ
    </p>

    @if($groups->isEmpty())
        <div class="alert alert-info">
            ยังไม่พบกลุ่มที่ต้องพิจารณา
        </div>
    @else
        @foreach($groups as $group)
            <div class="card mb-3">
                <div class="card-body">

                    <h5>กลุ่ม {{ $group->group_id }}</h5>

                    <p>
                        รายวิชา: {{ $group->subject_code }}
                        <br>
                        รหัสโครงงาน:
                        {{ $group->project?->display_project_code ?? 'ยังไม่มีข้อมูล' }}
                    </p>

                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>รหัสนักศึกษา</th>
                                <th>สถานะ</th>
                                <th>เหตุผล</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group->members as $member)
                                <tr>
                                    <td>{{ $member->username_std }}</td>
                                    <td>
                                        @if($member->topic2_confirmation_status === 'confirmed')
                                            <span class="badge bg-success">ยืนยัน</span>
                                        @elseif($member->topic2_confirmation_status === 'rejected')
                                            <span class="badge bg-danger">ไม่ดำเนินการต่อ</span>
                                        @else
                                            <span class="badge bg-warning text-dark">รอยืนยัน</span>
                                        @endif
                                    </td>
                                    
<td>
    {{ $member->confirmation_remark ?? '-' }}

   
@if($member->topic2_confirmation_status === 'rejected')

    @if(
        $group->members->count() === 1 &&
        $group->project &&
        $group->project->group_id != $group->group_id
    )
        {{-- กรณีอยู่คนเดียว: เริ่ม Project ใหม่ในกลุ่มเดิม --}}
        <form
            method="POST"
            action="{{ route('coordinator.transition-review.restart-solo', $group->group_id) }}"
            class="mt-2"
            onsubmit="return confirm('ยืนยันเริ่ม Project ใหม่ในกลุ่มเดิม?')"
        >
            @csrf

            <button type="submit" class="btn btn-sm btn-success">
                เริ่ม Project ใหม่ในกลุ่มเดิม
            </button>
        </form>

    @elseif(
        $group->members->count() > 1 &&
        $group->awaitingTopic2Resolution() &&
        !$group->members->contains('topic2_confirmation_status', 'pending')
    )
        {{-- กรณีมีสมาชิกยืนยันทำต่อ: แยกผู้ที่ Rejected --}}
        <form
            method="POST"
            action="{{ route('coordinator.transition-review.split', $group->group_id) }}"
            class="mt-2"
            onsubmit="return confirm('ยืนยันแยกนักศึกษาคนนี้ไปกลุ่ม CS403 ใหม่?')"
        >
            @csrf

            <input type="hidden"
                   name="username_std"
                   value="{{ $member->username_std }}">

            <button type="submit" class="btn btn-sm btn-primary">
                แยกกลุ่มเพื่อเริ่มโครงงานใหม่
            </button>
        </form>
    @endif

@endif

</td>

                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="alert alert-warning mb-0">
                        รอผู้ประสานงานพิจารณาการดำเนินการต่อ
                    </div>

                </div>
            </div>
               @endforeach
    @endif

    
<hr class="my-4">

<h4 class="mb-3">ประวัติการเปลี่ยนผ่าน CS403</h4>

@forelse($originalProjects as $entry)
    @php($original = $entry['project'])
    <section class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">
                CS303 กลุ่ม {{ $original->group->group_id }} · {{ $original->display_project_code }}
            </h5>
            <p class="mb-2"><span class="badge bg-secondary">{{ $entry['status'] }}</span></p>
            @foreach($entry['readyGroups'] as $readyGroup)
                <form method="POST" action="{{ route('coordinator.transition-review.activate', $readyGroup->group_id) }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary">
                        สร้างโครงงาน CS403 ให้กลุ่ม {{ $readyGroup->group_id }} จากคำยืนยันเดิม
                    </button>
                </form>
            @endforeach
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>สมาชิกกลุ่มเดิม</th>
                            <th>กลุ่ม CS403</th>
                            <th>รหัสโครงงาน CS403</th>
                            <th>ผลการเปลี่ยนผ่าน</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entry['rows'] as $row)
                            <tr>
                                <td>{{ $row['member']->username_std }} {{ $row['member']->student?->full_name }}</td>
                                <td>
                                    @if($row['left_group'] ?? false)<span class="text-muted">กลุ่มที่ออก</span><br>@endif
                                    {{ $row['group_id'] ?? '—' }}
                                    @if($row['show_current_group'] ?? false)
                                        <div class="mt-2 fw-semibold">ปัจจุบัน {{ $row['current_group']?->group_id ?? 'ยังไม่มีกลุ่ม' }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($row['left_group'] ?? false)<span class="text-muted">รหัสเดิม</span><br>@endif
                                    {{ $row['code'] ?? '—' }}
                                    @if(($row['show_current_group'] ?? false) && $row['current_group'])
                                        <div class="mt-2 fw-semibold">{{ $row['current_group']->project?->display_project_code ?? 'ยังไม่มีรหัสโครงงาน' }}</div>
                                    @endif
                                </td>
                                <td>{{ $row['status'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">ไม่พบรายชื่อสมาชิกกลุ่มเดิม</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@empty
    <p class="text-muted">ยังไม่พบกลุ่ม CS303 ที่เชื่อมกับการเปลี่ยนผ่าน</p>
@endforelse
{{ $originalProjects->links() }}

<h5 class="mt-4 mb-3">ประวัติการดำเนินการ CS403</h5>

<div class="card">
    <div class="card-body">
        @if($operationHistories->isEmpty())
            <div class="alert alert-info mb-0">
                ยังไม่มีประวัติการเปลี่ยนผ่าน
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>นักศึกษา</th>
                            <th>การดำเนินการ</th>
                            <th>กลุ่มเดิม</th>
                            <th>กลุ่มใหม่</th>
                            <th>รหัสโครงงานเดิม</th>
                            <th>รหัสโครงงานใหม่ ณ วันที่ดำเนินการ</th>
                            <th>เหตุผล</th>
                            <th>ผู้ดำเนินการ</th>
                            <th>วันที่</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($operationHistories as $history)
                            <tr>
                                <td>{{ $history->username_std }}</td>
                                <td>{{ match ($history->action) {
                                    'restart_solo' => 'เริ่มโครงงานใหม่ในกลุ่มเดิม',
                                    'leave' => 'ออกจากกลุ่ม · ยังเรียน CS403',
                                    'withdraw' => 'ถอนรายวิชา (W)',
                                    default => 'แยกกลุ่ม',
                                } }}</td>
                                <td>{{ $history->original_group_id }}</td>
                                <td>{{ $history->new_group_id ?? '—' }}</td>
                                <td>{{ $history->original_project_code ?? '—' }}</td>
                                <td>{{ $history->new_project_code ?? '—' }}</td>
                                <td>{{ $history->reason ?: '-' }}</td>
                                <td>{{ $history->processed_by }}</td>
                                <td>
                                    {{ \Carbon\Carbon::parse($history->created_at)->format('d/m/Y H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>


</div>
@endsection
