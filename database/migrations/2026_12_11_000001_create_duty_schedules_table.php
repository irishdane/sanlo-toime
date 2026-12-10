<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces the single "regular time in/out" on users with a weekly duty schedule:
 * one row per day the scholar has duty (1 = Monday … 7 = Sunday). Days without a row = no duty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duty_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day'); // ISO day: 1 = Mon … 7 = Sun
            $table->string('time_in', 5);
            $table->string('time_out', 5);
            $table->timestamps();

            $table->unique(['user_id', 'day']);
        });

        Schema::table('users', function (Blueprint $table) {
            // null = the scholar has not set up their schedule yet (different from "no duty at all").
            $table->timestamp('schedule_set_at')->nullable();
        });

        // Keep existing scholars' schedules: old single schedule becomes Mon–Fri.
        foreach (DB::table('users')->get(['id', 'sched_in', 'sched_out']) as $user) {
            foreach (range(1, 5) as $day) {
                DB::table('duty_schedules')->insert([
                    'user_id' => $user->id, 'day' => $day,
                    'time_in' => $user->sched_in, 'time_out' => $user->sched_out,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('users')->where('id', $user->id)->update(['schedule_set_at' => now()]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['sched_in', 'sched_out']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sched_in', 5)->default('08:00');
            $table->string('sched_out', 5)->default('17:00');
            $table->dropColumn('schedule_set_at');
        });
        Schema::dropIfExists('duty_schedules');
    }
};
