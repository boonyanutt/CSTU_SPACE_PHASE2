<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUSES = [
        'not_proposed', 'pending', 'approved', 'rejected', 'in_progress',
        'late_submission', 'submitted', 'passed', 'failed',
    ];

    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->enum('status_project', [...self::STATUSES, 'withdrawn'])->default('not_proposed')->change();
        });

        DB::table('projects')
            ->whereNotIn('status_project', ['passed', 'failed'])
            ->whereIn('group_id', DB::table('groups')->select('groups.group_id')
                ->join('cs403_leave_requests', 'cs403_leave_requests.group_id', '=', 'groups.group_id')
                ->where('groups.subject_code', 'CS403')
                ->where('groups.status_group', 'disbanded')
                ->where('cs403_leave_requests.status', 'approved'))
            ->update(['status_project' => 'withdrawn']);
    }

    public function down(): void
    {
        DB::table('projects')->where('status_project', 'withdrawn')->update(['status_project' => 'in_progress']);
        Schema::table('projects', function (Blueprint $table) {
            $table->enum('status_project', self::STATUSES)->default('not_proposed')->change();
        });
    }
};
