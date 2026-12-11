<?php

namespace App\Http\Controllers;

use App\Models\Cs403LeaveRequest;
use App\Models\Group;
use App\Models\Project;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Cs403LeaveRequestController extends Controller
{
    public function studentIndex()
    {
        $student = auth('student')->user();
        $requests = Cs403LeaveRequest::with('continuingGroup.project')
            ->where('student_id', $student->student_id)->latest('id')->paginate(20);
        $canRequest = $this->canRequest($student->currentGroup()->with('project')->first());

        return view('cs403.leave-requests', compact('requests', 'canRequest'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['kind' => 'sometimes|required|in:leave', 'reason' => 'required|string|max:1000']);
        $student = auth('student')->user();

        DB::transaction(function () use ($student, $data) {
            $group = $student->currentGroup()->lockForUpdate()->first();
            if (!$this->canRequest($group)) {
                throw ValidationException::withMessages(['reason' => 'ยื่นคำขอได้จากกลุ่ม CS403 ที่มีโครงงานยืนยันแล้ว']);
            }

            if (Cs403LeaveRequest::where('student_id', $student->student_id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['reason' => 'คุณมีคำขอที่รอพิจารณาอยู่แล้ว']);
            }

            Cs403LeaveRequest::create($data + [
                'kind' => 'leave',
                'student_id' => $student->student_id,
                'group_id' => $group->group_id,
                'project_code' => $group->project->display_project_code,
                'members_before' => $this->snapshot($group),
            ]);
        });

        return back()->with('success', 'ส่งคำขอให้ผู้ประสานงานแล้ว');
    }

    public function cancel(Cs403LeaveRequest $leaveRequest)
    {
        abort_unless((int) $leaveRequest->student_id === (int) auth('student')->user()->student_id, 403);
        $updated = Cs403LeaveRequest::whereKey($leaveRequest->id)->where('status', 'pending')
            ->update(['status' => 'cancelled', 'decided_at' => now()]);

        return back()->with($updated ? 'success' : 'error', $updated ? 'ยกเลิกคำขอแล้ว' : 'คำขอนี้ดำเนินการแล้ว');
    }

    public function coordinatorIndex()
    {
        $requests = Cs403LeaveRequest::with(['student', 'continuingGroup.project'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')->paginate(20);

        return view('cs403.leave-requests', compact('requests') + ['review' => true]);
    }

    public function decide(Request $request, Cs403LeaveRequest $leaveRequest)
    {
        $data = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'decision_reason' => 'required_if:decision,rejected|nullable|string|max:1000',
        ]);
        $reviewer = auth('web')->user();
        abort_unless($reviewer && ($reviewer->isAdmin() || $reviewer->isCoordinator()), 403);

        DB::transaction(function () use ($leaveRequest, $data, $reviewer) {
            $application = Cs403LeaveRequest::lockForUpdate()->findOrFail($leaveRequest->id);
            if ($application->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'คำขอนี้ดำเนินการแล้ว']);
            }

            if ($data['decision'] === 'approved') {
                $this->approve($application);
            }

            $application->update([
                'status' => $data['decision'],
                'decision_reason' => $data['decision_reason'] ?? null,
                'decided_by' => $reviewer->user_code,
                'decided_at' => now(),
            ]);
        });

        return back()->with('success', 'บันทึกผลคำขอแล้ว');
    }

    private function canRequest(?Group $group): bool
    {
        return $group?->subject_code === 'CS403' && $group->status_group === 'approved'
            && $group->project && (int) $group->project->group_id === (int) $group->group_id;
    }

    private function snapshot(Group $group): array
    {
        return $group->members()->with('student')->orderBy('groupmem_id')->get()
            ->map(fn ($member) => ['code' => $member->username_std, 'name' => $member->student?->full_name])
            ->all();
    }

    private function approve(Cs403LeaveRequest $application): void
    {
        if ($application->kind !== 'leave') {
            throw ValidationException::withMessages(['decision' => 'ระบบอนุมัติได้เฉพาะคำขอออกจากกลุ่ม']);
        }

        $student = Student::findOrFail($application->student_id);
        $originalGroup = Group::findOrFail($application->group_id);
        $group = $student->currentGroup()->lockForUpdate()->first();
        $sameTransition = $group && ((int) $group->group_id === (int) $originalGroup->group_id
            || Cs403LeaveRequest::where('group_id', $originalGroup->group_id)
                ->where('continuing_group_id', $group->group_id)->where('status', 'approved')->exists());
        if (!$sameTransition || !$this->canRequest($group)) {
            throw ValidationException::withMessages(['decision' => 'นักศึกษาไม่มีกลุ่ม CS403 ที่ดำเนินการได้แล้ว']);
        }

        $project = Project::lockForUpdate()->findOrFail($group->project_id);
        $enrollment = [
            'subject_code' => 'CS403', 'year' => $group->year, 'semester' => $group->semester,
        ];
        if (in_array($project->status_project, ['passed', 'failed'], true)
            || DB::table('student_enrollments')->where($enrollment)->where('project_id', $project->project_id)
                ->whereNotNull('grade')->exists()) {
            throw ValidationException::withMessages(['decision' => 'โครงงานนี้ปิดผลหรือบันทึกเกรดแล้ว']);
        }

        $application->fill([
            'group_id' => $group->group_id,
            'project_code' => $project->display_project_code,
            'members_before' => $this->snapshot($group),
        ]);
        $group->members()->where('username_std', $student->username_std)->delete();
        DB::table('student_enrollments')->updateOrInsert($enrollment + ['student_id' => $student->student_id], [
            'grade' => null,
            'project_id' => null,
            'updated_at' => now(),
        ]);

        $members = $group->members()->get();
        if ($members->count() === 1) {
            $remaining = $members->first();
            $newGroup = Group::create($enrollment + ['status_group' => 'approved']);
            $code = sprintf('%02d-%d-%02d_%s-%s1', $group->year % 100, $group->semester,
                $newGroup->group_id, $project->advisor_code ?: 'TBD', $remaining->student->student_type ?: 'r');
            $newProject = Project::create([
                'group_id' => $newGroup->group_id,
                'parent_project_id' => $project->project_id,
                'project_code' => $code,
                'project_name' => $project->project_name,
                'student_type' => $remaining->student->student_type ?: 'r',
                'project_type' => $project->project_type,
                'status_project' => 'in_progress',
            ]);
            foreach ($project->projectLecturers as $lecturer) {
                $newProject->projectLecturers()->create($lecturer->only(['user_code', 'relationship_id', 'sort_order']));
            }
            $remaining->update(['group_id' => $newGroup->group_id]);
            $newGroup->update(['project_id' => $newProject->project_id]);
            $newGroup->syncEnrollmentProject($newProject);
            $application->continuing_group_id = $newGroup->group_id;
        } elseif ($members->isNotEmpty()) {
            throw ValidationException::withMessages(['decision' => 'จำนวนสมาชิกกลุ่มเกินขอบเขตที่รองรับ']);
        }

        $group->update(['status_group' => 'disbanded']);
        $project->update(['status_project' => 'withdrawn']);
    }
}
