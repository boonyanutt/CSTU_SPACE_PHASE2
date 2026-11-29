<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_transition_splits', function (Blueprint $table) {
            $table->string('action')->default('split');
            $table->string('original_project_code')->nullable();
            $table->string('new_project_code')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('group_transition_splits', function (Blueprint $table) {
            $table->dropColumn(['action', 'original_project_code', 'new_project_code']);
        });
    }
};
