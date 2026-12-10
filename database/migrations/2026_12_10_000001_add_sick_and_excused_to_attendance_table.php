<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widen attendance.status from (present, absent) to
     * (present, absent, sick, excused) and add an excuse_note for
     * "absent with permission" rows.
     *
     * Laravel 10 cannot change an enum without doctrine/dbal, so the
     * change is done per driver.
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE attendance MODIFY status ENUM('present','absent','sick','excused') NOT NULL DEFAULT 'present'");

            Schema::table('attendance', function (Blueprint $table) {
                $table->string('excuse_note', 255)->nullable()->after('status');
            });

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE attendance DROP CONSTRAINT IF EXISTS attendance_status_check');
            DB::statement("ALTER TABLE attendance ADD CONSTRAINT attendance_status_check CHECK (status IN ('present','absent','sick','excused'))");

            Schema::table('attendance', function (Blueprint $table) {
                $table->string('excuse_note', 255)->nullable()->after('status');
            });

            return;
        }

        // sqlite: rebuild the table so the old CHECK constraint is replaced.
        $this->rebuildSqliteTable();
    }

    private function rebuildSqliteTable(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');

        Schema::create('attendance_rebuild', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('class_id')->constrained('classes')->onDelete('cascade');
            $table->foreignId('pupil_id')->constrained('pupils')->onDelete('cascade');
            $table->date('date');
            $table->string('status')->default('present');
            $table->string('excuse_note', 255)->nullable();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pupil_id', 'date']);
            $table->index(['class_id', 'date']);
        });

        DB::statement('INSERT INTO attendance_rebuild (id, school_id, class_id, pupil_id, date, status, excuse_note, teacher_id, created_at, updated_at)
            SELECT id, school_id, class_id, pupil_id, date, status, NULL, teacher_id, created_at, updated_at FROM attendance');

        Schema::drop('attendance');
        Schema::rename('attendance_rebuild', 'attendance');

        DB::statement('PRAGMA foreign_keys = ON');
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("UPDATE attendance SET status = 'absent' WHERE status IN ('sick','excused')");
            DB::statement("ALTER TABLE attendance MODIFY status ENUM('present','absent') NOT NULL DEFAULT 'present'");

            Schema::table('attendance', function (Blueprint $table) {
                $table->dropColumn('excuse_note');
            });

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement("UPDATE attendance SET status = 'absent' WHERE status IN ('sick','excused')");
            DB::statement('ALTER TABLE attendance DROP CONSTRAINT IF EXISTS attendance_status_check');
            DB::statement("ALTER TABLE attendance ADD CONSTRAINT attendance_status_check CHECK (status IN ('present','absent'))");

            Schema::table('attendance', function (Blueprint $table) {
                $table->dropColumn('excuse_note');
            });

            return;
        }

        // sqlite
        DB::statement('PRAGMA foreign_keys = OFF');
        DB::statement("UPDATE attendance SET status = 'absent' WHERE status IN ('sick','excused')");

        Schema::create('attendance_rebuild', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('class_id')->constrained('classes')->onDelete('cascade');
            $table->foreignId('pupil_id')->constrained('pupils')->onDelete('cascade');
            $table->date('date');
            $table->string('status')->default('present');
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pupil_id', 'date']);
            $table->index(['class_id', 'date']);
        });

        DB::statement('INSERT INTO attendance_rebuild (id, school_id, class_id, pupil_id, date, status, teacher_id, created_at, updated_at)
            SELECT id, school_id, class_id, pupil_id, date, status, teacher_id, created_at, updated_at FROM attendance');

        Schema::drop('attendance');
        Schema::rename('attendance_rebuild', 'attendance');
        DB::statement('PRAGMA foreign_keys = ON');
    }
};
