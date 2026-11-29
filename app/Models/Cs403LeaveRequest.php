<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cs403LeaveRequest extends Model
{
    protected $fillable = [
        'student_id', 'group_id', 'project_code', 'members_before', 'kind', 'status',
        'reason', 'decision_reason', 'decided_by', 'decided_at', 'continuing_group_id',
    ];

    protected $casts = ['members_before' => 'array', 'decided_at' => 'datetime'];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function continuingGroup()
    {
        return $this->belongsTo(Group::class, 'continuing_group_id', 'group_id');
    }
}
