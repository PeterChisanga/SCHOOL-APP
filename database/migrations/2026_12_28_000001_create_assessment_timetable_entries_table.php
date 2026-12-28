<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dated test and exam sittings, per class and term.
 *
 * Unlike timetable_entries (a weekly day x period grid for lessons), a test or
 * exam is a calendar event: one date, a start time and a duration. Each class
 * may sit only one paper per date+start slot (enforced by the unique key), and
 * the admin can still edit any row by hand — teacher clashes are highlighted,
 * never blocked, matching the lesson timetable's philosophy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->string('term', 20);
            $table->string('kind', 10); // test | exam
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->date('assessment_date');
            $table->time('start_time');
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->string('venue')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            // One paper per class per date+start: makes writes upserts and stops
            // an accidental double-booking of a class.
            $table->unique(['class_id', 'kind', 'term', 'assessment_date', 'start_time'], 'assess_class_kind_term_slot_unique');
            $table->index(['school_id', 'kind', 'term', 'published_at'], 'assess_school_kind_term_index');
            $table->index(['class_id', 'kind', 'term', 'assessment_date'], 'assess_class_schedule_index');
            $table->index(['teacher_id', 'assessment_date'], 'assess_teacher_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_timetable_entries');
    }
};
