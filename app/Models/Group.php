<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    protected $table = 'groups';
    protected $primaryKey = 'group_id';
    
    protected $fillable = [
        'group_id',
        'year',
        'semester',
        'subject_code',
        'status_group',
        'project_id',
    ];

    protected $casts = [
        'year' => 'integer',
        'semester' => 'integer',
    ];

    // Relationships
    public function members()
    {
        return $this->hasMany(GroupMember::class, 'group_id', 'group_id');
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'group_members', 'group_id', 'username_std', 'group_id', 'username_std');
    }

    public function invitations()
    {
        return $this->hasMany(GroupInvitation::class, 'group_id', 'group_id');
    }

    public function pendingInvitations()
    {
        return $this->invitations()->where('status', 'pending');
    }

    // Helper methods
    public function getMemberCount()
    {
        return $this->members()->count();
    }

    public function canAddMember()
    {
        return $this->getMemberCount() < 2;
    }

    public function getCreator()
    {
        return $this->members()->first()?->student;
    }

    // ตรวจสอบว่ามีคำเชิญที่รอการตอบรับอยู่หรือไม่
    public function hasPendingInvitation()
    {
        return $this->invitations()->where('status', 'pending')->exists();
    }

    // ตรวจสอบว่าสามารถเสนอหัวข้อโครงงานได้หรือไม่
    public function canProposeProject()
    {
        // ต้อง status_group = 'created', 'member_added' หรือ 'member_left'
        if (!in_array($this->status_group, ['created', 'member_added', 'member_left'])) {
            return false;
        }

        // ถ้ามีคำเชิญที่รอการตอบรับอยู่ → ยังเสนอไม่ได้
        if ($this->hasPendingInvitation()) {
            return false;
        }

        // ถ้าโครงงานได้รับการอนุมัติหรืออยู่ระหว่างดำเนินการแล้ว → ไม่สามารถเสนอใหม่ได้
        if ($this->project && in_array($this->project->status_project, [
            'pending', 'approved', 'in_progress', 'submitted', 'late_submission', 'passed', 'failed'
        ])) {
            return false;
        }

        // ถ้าไม่มีคำเชิญรออยู่ และยังไม่ได้รับการอนุมัติ → เสนอได้
        return true;
    }

    // Relationship กับ Project
    public function project()
    {
    return $this->belongsTo(Project::class, 'project_id', 'project_id');
    }

    public function awaitingTopic2Resolution(): bool
    {
        return $this->subject_code === 'CS403'
            && $this->project
            && (int) $this->project->group_id !== (int) $this->group_id;
    }

    public function canActivateTopic2(): bool
    {
        return $this->awaitingTopic2Resolution()
            && $this->getMemberCount() > 0
            && !$this->members()->where(fn ($query) => $query
                ->whereNull('topic2_confirmation_status')
                ->orWhere('topic2_confirmation_status', '!=', 'confirmed'))->exists();
    }

    public function canDeclineTopic2(?GroupMember $member): bool
    {
        if (!$member || !$this->awaitingTopic2Resolution()) {
            return false;
        }

        return $member->topic2_confirmation_status === 'pending'
            || ($member->topic2_confirmation_status === 'confirmed'
                && $this->members->contains('topic2_confirmation_status', 'rejected'));
    }

    public function topic2ProgressLabel(?GroupMember $member): ?string
    {
        if ($this->awaitingTopic2Resolution()) {
            return match ($member?->topic2_confirmation_status) {
                'rejected' => 'ไม่ทำหัวข้อเดิมต่อ · รอผู้ประสานงาน',
                'confirmed' => $this->canDeclineTopic2($member)
                    ? 'ยืนยันทำต่อแล้ว · รอผู้ประสานงาน'
                    : 'ยืนยันทำต่อแล้ว · รอสมาชิก',
                default => 'รอยืนยันทำหัวข้อเดิมต่อ',
            };
        }

        if ($this->subject_code !== 'CS403') {
            return null;
        }

        return match ($this->project?->status_project) {
            'not_proposed' => 'รอเสนอหัวข้อใหม่',
            'in_progress' => 'กำลังดำเนินการ CS403',
            default => null,
        };
    }

    public function activateTopic2(): void
    {
        if (!$this->canActivateTopic2()) {
            return;
        }

        $previous = $this->project;
        $count = $this->getMemberCount();
        $samePair = $count === 2
            && $this->members()->orderBy('username_std')->pluck('username_std')->all()
                === $previous->group->members()->orderBy('username_std')->pluck('username_std')->all();
        $code = sprintf('%02d-%d-%02d_%s-%s%d', $this->year % 100, $this->semester,
            $this->group_id, $previous->advisor_code ?: 'TBD', $previous->student_type, $count);
        $project = Project::create([
            'group_id' => $this->group_id,
            'parent_project_id' => $previous->project_id,
            'project_name' => $previous->project_name,
            'project_code' => $code,
            'continuation_code' => $samePair ? $previous->display_project_code : null,
            'student_type' => $previous->student_type,
            'project_type' => $previous->project_type,
            'status_project' => 'in_progress',
        ]);

        foreach ($previous->projectLecturers as $lecturer) {
            $project->projectLecturers()->create($lecturer->only(['user_code', 'relationship_id', 'sort_order']));
        }

        $this->update(['project_id' => $project->project_id]);
        $this->syncEnrollmentProject($project);
    }

    public function syncEnrollmentProject(Project $project): void
    {
        \Illuminate\Support\Facades\DB::table('student_enrollments')
            ->where('subject_code', $this->subject_code)
            ->where('year', $this->year)
            ->where('semester', $this->semester)
            ->whereIn('student_id', $this->students()->select('student.student_id')->get()->pluck('student_id'))
            ->update(['project_id' => $project->project_id, 'updated_at' => now()]);
    }

    // Relationship กับ Project Proposals
    public function proposals()
    {
        return $this->hasMany(ProjectProposal::class, 'group_id', 'group_id');
    }

    public function latestProposal()
    {
        return $this->hasOne(ProjectProposal::class, 'group_id', 'group_id')->latestOfMany('proposed_at');
    }

    // Accessor สำหรับ ID ที่ coordinator เห็น (format: 01-01 คือ semester-group_id)
    public function getDisplayIdAttribute()
    {
        return sprintf('%02d-%02d', $this->semester, $this->group_id);
    }

    // ดึงสมาชิกคนที่ 1 (คนสร้างกลุ่ม)
    public function getFirstMemberAttribute()
    {
        return $this->members()->orderBy('groupmem_id', 'asc')->first()?->student;
    }

    // ดึงสมาชิกคนที่ 2 (คนที่กดรับคำเชิญ)
    public function getSecondMemberAttribute()
    {
        return $this->members()->orderBy('groupmem_id', 'asc')->skip(1)->first()?->student;
    }
}
