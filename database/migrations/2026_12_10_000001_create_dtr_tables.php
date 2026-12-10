<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each scholar's default (regular) duty schedule.
        Schema::table('users', function (Blueprint $table) {
            $table->string('student_no')->nullable()->after('name');
            $table->string('sched_in', 5)->default('08:00');
            $table->string('sched_out', 5)->default('17:00');
        });

        // A scanned / photographed DTR sheet that a scholar uploaded.
        Schema::create('dtr_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->timestamps();
        });

        // One row per duty day.
        Schema::create('dtr_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dtr_upload_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('status', 20)->default('regular'); // regular | swap | change_sched | absent
            $table->string('sched_in', 5)->nullable();
            $table->string('sched_out', 5)->nullable();
            $table->string('time_in', 5)->nullable();
            $table->string('time_out', 5)->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('undertime_minutes')->default(0);
            $table->unsignedInteger('minutes_rendered')->default(0);
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dtr_entries');
        Schema::dropIfExists('dtr_uploads');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['student_no', 'sched_in', 'sched_out']);
        });
    }
};
