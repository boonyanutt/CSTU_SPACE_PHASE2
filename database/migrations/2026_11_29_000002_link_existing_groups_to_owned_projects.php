<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('groups')->whereNull('project_id')->whereExists(function ($query) {
            $query->selectRaw('1')->from('projects')->whereColumn('projects.group_id', 'groups.group_id');
        })->update([
            'project_id' => DB::raw('(SELECT projects.project_id FROM projects WHERE projects.group_id = groups.group_id)'),
        ]);
    }

    public function down(): void
    {
        // Keep valid group-to-project links on rollback.
    }
};
