<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
         //เพิ่มสถานที่สอบในฐานข้อมูล
        Schema::table('projects', function (Blueprint $table) {
            $table->string('exam_location', 255)
                  ->nullable()
                  ->after('exam_end_time');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('exam_location');
        });
    }
};