<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('continuation_code')->nullable();
        });

        DB::table('projects as current')
            ->join('groups as current_group', 'current_group.group_id', '=', 'current.group_id')
            ->join('projects as previous', 'previous.project_id', '=', 'current.parent_project_id')
            ->join('groups as previous_group', 'previous_group.group_id', '=', 'previous.group_id')
            ->where('current_group.subject_code', 'CS403')
            ->where('previous_group.subject_code', 'CS303')
            ->whereColumn('current_group.project_id', 'current.project_id')
            ->select('current.project_id', 'current.group_id', 'previous.group_id as previous_group_id', 'previous.project_code')
            ->chunkById(100, function ($projects) {
                foreach ($projects as $project) {
                    $members = DB::table('group_members')
                        ->whereIn('group_id', [$project->group_id, $project->previous_group_id])
                        ->orderBy('username_std')
                        ->get(['group_id', 'username_std', 'topic2_confirmation_status'])
                        ->groupBy('group_id');
                    $current = $members->get($project->group_id, collect());
                    $previous = $members->get($project->previous_group_id, collect());

                    if ($current->count() === 2
                        && $current->every(fn ($member) => $member->topic2_confirmation_status === 'confirmed')
                        && $current->pluck('username_std')->all() === $previous->pluck('username_std')->all()) {
                        DB::table('projects')->where('project_id', $project->project_id)
                            ->update(['continuation_code' => $project->project_code]);
                    }
                }
            }, 'current.project_id', 'project_id');
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('continuation_code');
        });
    }
};
