@extends(!empty($review) ? 'layouts.app' : 'layouts.student')

@section('content')
<div class="container py-4">
    <a href="{{ !empty($review) ? route('coordinator.transition-review') : route('student.menu') }}" class="btn btn-outline-secondary mb-3">ย้อนกลับ</a>
    <h3 class="mb-3">คำขอออกจากกลุ่มและถอนรายวิชา CS403</h3>
    @foreach(['success' => 'success', 'error' => 'danger'] as $key => $style)
        @if(session($key))
            <div class="alert alert-{{ $style }}">{{ session($key) }}</div>
        @endif
    @endforeach
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @if($canRequest ?? false)
        <form method="POST" action="{{ route('student.cs403.leave-requests.store') }}" class="card card-body mb-4">
            @csrf
            <label for="kind" class="form-label">ประเภทคำขอ</label>
            <select name="kind" id="kind" class="form-select mb-3" required>
                <option value="leave" @selected(old('kind') === 'leave')>ออกจากกลุ่ม แต่ยังเรียน CS403</option>
                <option value="withdraw" @selected(old('kind') === 'withdraw')>ถอนรายวิชา CS403 (W)</option>
            </select>
            <label for="reason" class="form-label">เหตุผล</label>
            <textarea name="reason" id="reason" maxlength="1000" class="form-control mb-3" required>{{ old('reason') }}</textarea>
            <button class="btn btn-primary align-self-start">ส่งคำขอ</button>
        </form>
    @endif

    @php($statusLabels = ['pending' => 'รอพิจารณา', 'approved' => 'อนุมัติ', 'rejected' => 'ไม่อนุมัติ', 'cancelled' => 'ยกเลิกแล้ว'])
    @forelse($requests as $item)
        <article class="card card-body mb-3">
            <h5>
                {{ $item->kind === 'withdraw' ? 'ถอนรายวิชา (W)' : 'ออกจากกลุ่ม แต่ยังเรียนต่อ' }}
                <span class="badge bg-secondary">{{ $statusLabels[$item->status] }}</span>
            </h5>
            @if(!empty($review))
                <div>ผู้ยื่น {{ $item->student?->username_std }} {{ $item->student?->full_name }}</div>
            @endif
            <div>กลุ่มเดิม {{ $item->group_id }} · {{ $item->project_code }} · ยื่นเมื่อ {{ $item->created_at->format('d/m/Y H:i') }}</div>
            <div class="mt-2">สมาชิกกลุ่มเดิม</div>
            <ul class="mb-2">
                @foreach($item->members_before as $member)
                    <li>{{ $member['code'] }} {{ $member['name'] }}</li>
                @endforeach
            </ul>
            <p class="mb-2">เหตุผล {{ $item->reason }}</p>
            @if($item->decided_by)
                <div>ผู้พิจารณา {{ $item->decided_by }} · {{ $item->decided_at?->format('d/m/Y H:i') }}</div>
            @endif
            @if($item->decision_reason)
                <div>เหตุผลการพิจารณา {{ $item->decision_reason }}</div>
            @endif
            @if($item->continuing_group_id)
                <div>
                    สมาชิกที่เหลือทำหัวข้อเดิมต่อในกลุ่ม {{ $item->continuing_group_id }}
                    · {{ $item->continuingGroup?->project?->display_project_code ?? '—' }}
                </div>
            @endif
            @if($item->status === 'pending')
                @if(!empty($review))
                    <form method="POST" action="{{ route('coordinator.cs403.leave-requests.decide', $item) }}" class="mt-3">
                        @csrf
                        <label class="form-label" for="decision-reason-{{ $item->id }}">เหตุผลการพิจารณา (ต้องระบุเมื่อไม่อนุมัติ)</label>
                        <textarea id="decision-reason-{{ $item->id }}" name="decision_reason" maxlength="1000" class="form-control mb-2"></textarea>
                        <button class="btn btn-success" name="decision" value="approved">อนุมัติ</button>
                        <button class="btn btn-outline-danger" name="decision" value="rejected">ไม่อนุมัติ</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('student.cs403.leave-requests.cancel', $item) }}" class="mt-3">
                        @csrf
                        <button class="btn btn-outline-danger">ยกเลิกคำขอ</button>
                    </form>
                @endif
            @endif
        </article>
    @empty
        <p class="text-muted">ยังไม่มีคำขอ</p>
    @endforelse
    {{ $requests->links() }}
</div>
@endsection
