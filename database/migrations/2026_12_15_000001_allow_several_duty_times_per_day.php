<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scholars can have more than one duty time in a day (e.g. 8–10am and 4–6pm).
 * - duty_schedules: several rows per weekday, told apart by their start time.
 * - dtr_entries: one row per duty time ("shift" 1, 2, …) on a date.
 * New unique keys are added before the old ones are dropped, because MySQL
 * needs an index starting with user_id for the foreign key at all times.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('duty_schedules', function (Blueprint $table) {
            $table->unique(['user_id', 'day', 'time_in']);
        });
        Schema::table('duty_schedules', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'day']);
        });

        Schema::table('dtr_entries', function (Blueprint $table) {
            $table->unsignedTinyInteger('shift')->default(1)->after('date'); // 1st, 2nd, … duty time of the day
        });
        Schema::table('dtr_entries', function (Blueprint $table) {
            $table->unique(['user_id', 'date', 'shift']);
        });
        Schema::table('dtr_entries', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        // Going back keeps only the first duty time of each day.
        \Illuminate\Support\Facades\DB::table('dtr_entries')->where('shift', '>', 1)->delete();
        Schema::table('dtr_entries', function (Blueprint $table) {
            $table->unique(['user_id', 'date']);
        });
        Schema::table('dtr_entries', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'date', 'shift']);
            $table->dropColumn('shift');
        });

        $keep = \Illuminate\Support\Facades\DB::table('duty_schedules')
            ->selectRaw('min(id) as id')->groupBy('user_id', 'day')->pluck('id');
        \Illuminate\Support\Facades\DB::table('duty_schedules')->whereNotIn('id', $keep)->delete();
        Schema::table('duty_schedules', function (Blueprint $table) {
            $table->unique(['user_id', 'day']);
        });
        Schema::table('duty_schedules', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'day', 'time_in']);
        });
    }
};
