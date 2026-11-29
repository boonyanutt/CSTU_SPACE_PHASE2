
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_transition_splits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('original_group_id');
            $table->unsignedBigInteger('new_group_id')->unique();
            $table->string('username_std');
            $table->text('reason')->nullable();
            $table->string('processed_by');
            $table->timestamps();

            $table->unique(['original_group_id', 'username_std']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_transition_splits');
    }
};
