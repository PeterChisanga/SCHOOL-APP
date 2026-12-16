<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Term boundaries per school. Attendance is recorded per day, so a
     * per-pupil "attendance sheet for a term" needs the term's date range.
     *
     * Read path is a point lookup on (school_id, year, term) -> unique index.
     */
    public function up(): void
    {
        Schema::create('term_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('term'); // 1, 2, 3
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();

            $table->unique(['school_id', 'year', 'term']);
            $table->index(['school_id', 'starts_on', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('term_dates');
    }
};
