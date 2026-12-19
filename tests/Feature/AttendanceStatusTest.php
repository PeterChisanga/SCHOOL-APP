<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\Pupil;
use App\Models\School;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The register must accept four statuses — present, absent, sick and
 * absent-with-permission — and "with permission" must carry a reason.
 */
class AttendanceStatusTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private ClassModel $class;
    private Teacher $teacherRecord;
    private User $teacherUser;
    private Pupil $pupil;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::create([
            'first_name' => 'Owner', 'last_name' => 'Beta',
            'phone_number' => '260971000099',
            'user_type' => 'admin',
            'password' => bcrypt('secret'),
        ]);

        $this->school = School::create([
            'name' => 'Beta Primary', 'address' => 'Ndola', 'owner_id' => $owner->id,
        ]);
        $this->class  = ClassModel::create(['name' => 'Grade 2', 'school_id' => $this->school->id]);

        $this->teacherUser = User::create([
            'first_name'   => 'Tina',
            'last_name'    => 'Teacher',
            'phone_number' => '260971000001',
            'user_type'    => 'teacher',
            'school_id'    => $this->school->id,
            'password'     => bcrypt('secret'),
        ]);

        $this->teacherRecord = Teacher::create([
            'first_name'     => 'Tina',
            'last_name'      => 'Teacher',
            'gender'         => 'F',
            'phone'          => '260971000001',
            'marital_status' => 'Single',
            'date_of_birth'  => '1990-01-01',
            'school_id'      => $this->school->id,
            'class_id'       => $this->class->id,
            'user_id'        => $this->teacherUser->id,
        ]);

        $this->pupil = Pupil::create([
            'first_name'    => 'Miso',
            'last_name'     => 'Pupil',
            'gender'        => 'M',
            'religion'      => 'Christian',
            'date_of_birth' => '2016-02-02',
            'school_id'     => $this->school->id,
            'class_id'      => $this->class->id,
        ]);
    }

    private function register(array $status, array $notes = [])
    {
        return $this->actingAs($this->teacherUser)->post(route('attendance.store'), [
            'date'        => now()->toDateString(),
            'status'      => $status,
            'excuse_note' => $notes,
        ]);
    }

    public function test_sick_status_is_recorded(): void
    {
        $this->register([$this->pupil->id => Attendance::SICK])->assertRedirect();

        $this->assertDatabaseHas('attendance', [
            'pupil_id' => $this->pupil->id,
            'status'   => Attendance::SICK,
            'date'     => now()->toDateString(),
        ]);
    }

    public function test_absent_with_permission_requires_a_reason(): void
    {
        $this->register([$this->pupil->id => Attendance::EXCUSED])
            ->assertSessionHasErrors('excuse_note');

        $this->assertDatabaseMissing('attendance', ['pupil_id' => $this->pupil->id]);
    }

    public function test_absent_with_permission_stores_the_reason(): void
    {
        $this->register(
            [$this->pupil->id => Attendance::EXCUSED],
            [$this->pupil->id => 'Medical appointment — approved by head teacher']
        )->assertRedirect();

        $this->assertDatabaseHas('attendance', [
            'pupil_id'    => $this->pupil->id,
            'status'      => Attendance::EXCUSED,
            'excuse_note' => 'Medical appointment — approved by head teacher',
        ]);
    }

    public function test_switching_back_to_present_clears_the_reason(): void
    {
        $this->register(
            [$this->pupil->id => Attendance::EXCUSED],
            [$this->pupil->id => 'Family funeral']
        )->assertRedirect();

        $this->register(
            [$this->pupil->id => Attendance::PRESENT],
            [$this->pupil->id => 'stale note that must not survive']
        )->assertRedirect();

        $this->assertDatabaseHas('attendance', [
            'pupil_id'    => $this->pupil->id,
            'status'      => Attendance::PRESENT,
            'excuse_note' => null,
        ]);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->register([$this->pupil->id => 'holiday'])
            ->assertSessionHasErrors('status.' . $this->pupil->id);

        $this->assertDatabaseMissing('attendance', ['pupil_id' => $this->pupil->id]);
    }

    public function test_other_teachers_class_cannot_be_marked(): void
    {
        $otherClass = ClassModel::create(['name' => 'Grade 3', 'school_id' => $this->school->id]);
        $otherPupil = Pupil::create([
            'first_name'    => 'Not',
            'last_name'     => 'Mine',
            'gender'        => 'F',
            'religion'      => 'Christian',
            'date_of_birth' => '2015-03-03',
            'school_id'     => $this->school->id,
            'class_id'      => $otherClass->id,
        ]);

        // The roster is the teacher's own class, so a posted foreign pupil is
        // ignored — the register still saves for the own roster only.
        $this->register([$otherPupil->id => Attendance::PRESENT])->assertRedirect();

        $this->assertDatabaseMissing('attendance', ['pupil_id' => $otherPupil->id]);
        $this->assertDatabaseHas('attendance', [
            'pupil_id' => $this->pupil->id,
            'status'   => Attendance::ABSENT,
        ]);
    }
}
