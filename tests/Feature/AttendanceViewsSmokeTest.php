<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\Pupil;
use App\Models\School;
use App\Models\Teacher;
use App\Models\TermDate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke-render every attendance screen that now reports four statuses,
 * so a blade typo or a missing variable fails CI instead of the school day.
 */
class AttendanceViewsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private ClassModel $class;
    private Pupil $pupil;
    private User $teacherUser;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::create([
            'first_name' => 'Owner', 'last_name' => 'Smoke',
            'phone_number' => '260973000099',
            'user_type' => 'admin',
            'password' => bcrypt('secret'),
        ]);

        $this->school = School::create([
            'name' => 'Smoke Primary', 'address' => 'Kitwe', 'owner_id' => $owner->id,
        ]);

        $this->class = ClassModel::create(['name' => 'Grade 5', 'school_id' => $this->school->id]);

        $this->pupil = Pupil::create([
            'first_name' => 'Sipiwe', 'last_name' => 'Zulu',
            'gender' => 'F', 'religion' => 'Christian',
            'date_of_birth' => '2013-09-09',
            'school_id' => $this->school->id, 'class_id' => $this->class->id,
        ]);

        $this->teacherUser = User::create([
            'first_name' => 'Tim', 'last_name' => 'Teacher',
            'phone_number' => '260973000001',
            'user_type' => 'teacher',
            'school_id' => $this->school->id,
            'password' => bcrypt('secret'),
        ]);

        Teacher::create([
            'first_name' => 'Tim', 'last_name' => 'Teacher',
            'gender' => 'M', 'phone' => '260973000001',
            'marital_status' => 'Single', 'date_of_birth' => '1988-01-01',
            'school_id' => $this->school->id,
            'class_id' => $this->class->id,
            'user_id' => $this->teacherUser->id,
        ]);

        $this->admin = User::create([
            'first_name' => 'Ada', 'last_name' => 'Admin',
            'phone_number' => '260973000002',
            'user_type' => 'admin',
            'school_id' => $this->school->id,
            'password' => bcrypt('secret'),
        ]);

        TermDate::forSchool($this->school->id, (int) now()->year);

        $today = now()->toDateString();
        $this->seedDay($today, Attendance::PRESENT, null);
        $this->seedDay($today, Attendance::SICK, null); // upsert on pupil/date, keeps last
    }

    private function seedDay(string $date, string $status, ?string $note): void
    {
        Attendance::updateOrCreate(
            ['pupil_id' => $this->pupil->id, 'date' => $date],
            [
                'school_id' => $this->school->id,
                'class_id' => $this->class->id,
                'status' => $status,
                'excuse_note' => $note,
            ]
        );
    }

    public function test_teacher_attendance_screens_render(): void
    {
        $this->actingAs($this->teacherUser)->get(route('attendance.index'))->assertOk();
        $this->actingAs($this->teacherUser)->get(route('attendance.register'))->assertOk();
        $this->actingAs($this->teacherUser)->get(route('attendance.stats'))->assertOk();
        $this->actingAs($this->teacherUser)->get(route('attendance.days'))->assertOk();
        $this->actingAs($this->teacherUser)->get(route('attendance.pdf'))->assertOk();
        $this->actingAs($this->teacherUser)
            ->get(route('attendance.pupil', ['pupil' => $this->pupil->id]))
            ->assertOk();
    }

    public function test_admin_attendance_screens_render(): void
    {
        $this->actingAs($this->admin)->get(route('admin.attendance.index'))->assertOk();
        $this->actingAs($this->admin)
            ->get(route('admin.attendance.show', ['class' => $this->class->id]))
            ->assertOk();
        $this->actingAs($this->admin)
            ->get(route('admin.attendance.pdf', ['class' => $this->class->id]))
            ->assertOk();
        $this->actingAs($this->admin)->get(route('term-dates.index'))->assertOk();
    }
}
