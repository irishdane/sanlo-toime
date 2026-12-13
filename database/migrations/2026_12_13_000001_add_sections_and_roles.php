<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Library sections where scholars render duty. Added here so the live site gets them too. */
    private const SECTIONS = [
        "Reader's Information Services",
        'Music Section',
        'Science & Technology Section',
        'Social Sciences',
        'Civil Law Section',
        'Graduate School Section',
        'Filipiniana Section',
        'Religion',
        'Humanities Section',
        'Serials',
    ];

    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        $now = now();
        DB::table('sections')->insert(array_map(
            fn ($name) => ['name' => $name, 'created_at' => $now, 'updated_at' => $now],
            self::SECTIONS
        ));

        Schema::table('users', function (Blueprint $table) {
            // scholar | head | coordinator
            $table->string('role', 20)->default('scholar')->index()->after('student_no');
            $table->foreignId('section_id')->nullable()->after('role')->constrained()->nullOnDelete();
            // Set when a head librarian (or the coordinator) confirms the scholar belongs to the section.
            $table->timestamp('section_confirmed_at')->nullable()->after('section_id');
        });

        // Which sections each head librarian looks after.
        Schema::create('head_section', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'section_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('head_section');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('section_id');
            $table->dropColumn(['role', 'section_confirmed_at']);
        });
        Schema::dropIfExists('sections');
    }
};
