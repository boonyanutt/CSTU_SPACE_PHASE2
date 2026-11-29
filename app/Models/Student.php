<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Student extends Authenticatable
{
    use Notifiable;

    protected $table = 'student';
    protected $primaryKey = 'student_id';
    public $timestamps = false; // ไม่ใช้ timestamps
    
    protected $fillable = [
        'firstname_std',
        'lastname_std',
        'email_std',
        'course_code',
        'semester',
        'year',
        'department',
        'student_type',
        'username_std',
        'password_std',
        'role',
        'grade_cs303',
    ];

    protected $hidden = [
        'password_std',
    ];

    protected $casts = [
        'password_std' => 'hashed',
    ];

    // Override auth field names
    public function getAuthIdentifierName()
    {
        return 'username_std';
    }

    public function getAuthPassword()
    {
        return $this->password_std;
    }

    // Relationships
    public function groupMembers()
    {
        return $this->hasMany(GroupMember::class, 'username_std', 'username_std');
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_members', 'username_std', 'group_id', 'username_std', 'group_id');
    }

    public function sentInvitations()
    {
        return $this->hasMany(GroupInvitation::class, 'inviter_username', 'username_std');
    }

    public function receivedInvitations()
    {
        return $this->hasMany(GroupInvitation::class, 'invitee_username', 'username_std');
    }

    public function pendingInvitations()
    {
        return $this->receivedInvitations()->where('status', 'pending');
    }

    // Helper methods
    public function getFullNameAttribute()
    {
        return $this->firstname_std . ' ' . $this->lastname_std;
    }

    public function hasGroup()
    {
        if ($this->course_code === 'CS403') {
            return $this->currentGroup()->exists();
        }
        return $this->groups()->exists();
    }

    public function hasWithdrawnCs403(): bool
    {
        return $this->course_code === 'CS403'
            && \Illuminate\Support\Facades\DB::table('student_enrollments')
                ->where('student_id', $this->student_id)
                ->where('subject_code', 'CS403')
                ->where('year', $this->year)
                ->where('semester', $this->semester)
                ->where('grade', 'W')
                ->exists();
    }

    public function currentGroup()
    {
        return $this->groups()
            ->where('groups.subject_code', $this->course_code)
            ->where('groups.year', $this->year)
            ->where('groups.semester', $this->semester)
            ->orderByDesc('groups.group_id');
    }

    public function canCreateGroup()
    {
        return !$this->hasGroup() && !$this->hasWithdrawnCs403();
    }

    public function canJoinGroup()
    {
        return !$this->hasGroup() && !$this->hasWithdrawnCs403();
    }

    /**
     * Get the role that the student belongs to
     */
    public function roleData()
    {
        return $this->belongsTo(Role::class, 'role', 'role');
    }
    public function hasPassedCS303()
{
    $gradeMap = [
        'A'  => 4.0,
        'B+' => 3.5,
        'B'  => 3.0,
        'C+' => 2.5,
        'C'  => 2.0,
        'D+' => 1.5,
        'D'  => 1.0,
        'F'  => 0,
    ];

    if (!$this->grade_cs303) {
        return false;
    }

    return ($gradeMap[$this->grade_cs303] ?? 0) >= 2.0;
}
}
