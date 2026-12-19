<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\Pupil;
use App\Models\School;
use App\Models\TermDate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Term dates + the per-pupil attendance sheet.
 */
class AttendanceSheetTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private School $otherSchool;
    private ClassModel $class;
    private Pupil $pupil;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerA = User::create([
            'first_name' => 'Owner', 'last_name' => 'Gamma',
            'phone_number' => '260972000010',
            'user_type' => 'admin',
            'password' => bcrypt('secret'),
        ]);
        $ownerB = User::create([
            'first_name' => 'Owner', 'last_name' => 'Delta',
            'phone_number' => '260972000011',
            'user_type' => 'admin',
            'password' => bcrypt('secret'),
        ]);

        $this->school      = School::create(['name' => 'Gamma Secondary', 'owner_id' => $ownerA->id]);
        $this->otherSchool = School::create(['name' => 'Delta Secondary', 'owner_id' => $ownerB->id]);
        $this->class       = ClassModel::create(['name' => 'Form 1', 'school_id' => $this->school->id]);

        $this->pupil = Pupil::create([
            'first_name'    => 'Lweendo',
            'last_name'     => 'Hamweene',
            'gender'        => 'F',
            'religion'      => 'Christian',
            'date_of_birth' => '2010-06-06',
            'school_id'     => $this->school->id,
            'class_id'      => $this->class->id,
        ]);

        $this->admin = User::create([
            'first_name'   => 'Ada', 'last_name' => 'Admin',
            'phone_number' => '260972000001',
            'user_type'    => 'admin',
            'school_id'    => $this->school->id,
            'password'     => bcrypt('secret'),
        ]);
    }

    public function test_pupil_sheet_counts_every_status_for_the_term(): void
    {
        $term = TermDate::create([
            'school_id' => $this->school->id,
            'year'      => 2026,
            'term'      => 1,
            'starts_on' => '2026-01-05',
            'ends_on'   => '2026-01-09', // Mon-Fri, 5 school days
        ]);

        $rows = [
            '2026-01-05' => [Attendance::PRESENT, null],
            '2026-01-06' => [Attendance::PRESENT, null],
            '2026-01-07' => [Attendance::SICK, null],
            '2026-01-08' => [Attendance::EXCUSED, 'Permission: clinic visit (head teacher)'],
        ];

        foreach ($rows as $date => [$status, $note]) {
            Attendance::create([
                'school_id' => $this->school->id,
                'class_id'  => $this->class->id,
                'pupil_id'  => $this->pupil->id,
                'date'      => $date,
                'status'    => $status,
                'excuse_note' => $note,
            ]);
        }

        $response = $this->actingAs($this->admin)->get(
            route('admin.attendance.pupil', ['pupil' => $this->pupil->id, 'year' => 2026, 'term' => 1])
        );

        $response->assertOk();

        $counts = $response->viewData('counts');
        $this->assertSame(2, $counts[Attendance::PRESENT]);
        $this->assertSame(0, $counts[Attendance::ABSENT]);
        $this->assertSame(1, $counts[Attendance::SICK]);
        $this->assertSame(1, $counts[Attendance::EXCUSED]);

        $this->assertSame(5, $response->viewData('schoolDays'));
        $this->assertSame(4, $response->viewData('recorded'));
        $this->assertEqualsWithDelta(50.0, $response->viewData('rate'), 0.001); // 2 of 4 recorded days present

        $response->assertSee('Permission: clinic visit');
        $response->assertSee('Absent (permission)');

        $pdf = $this->actingAs($this->admin)->get(route('admin.attendance.pupil.pdf', [
            'pupil' => $this->pupil->id, 'year' => 2026, 'term' => 1,
        ]));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
    }

    public function test_sheet_lists_unrecorded_weekdays_as_blank_rows(): void
    {
        TermDate::create([
            'school_id' => $this->school->id,
            'year'      => 2026,
            'term'      => 1,
            'starts_on' => '2026-01-05',
            'ends_on'   => '2026-01-09',
        ]);

        $response = $this->actingAs($this->admin)->get(
            route('admin.attendance.pupil', ['pupil' => $this->pupil->id, 'year' => 2026, 'term' => 1])
        );

        $response->assertOk();
        $this->assertSame(5, $response->viewData('schoolDays'));
        $this->assertSame(0, $response->viewData('recorded'));
        $this->assertNull($response->viewData('rate'));
    }

    public function test_another_school_admin_cannot_open_the_pupil_sheet(): void
    {
        $outsider = User::create([
            'first_name'   => 'Eve', 'last_name' => 'Outsider',
            'phone_number' => '260972000002',
            'user_type'    => 'admin',
            'school_id'    => $this->otherSchool->id,
            'password'     => bcrypt('secret'),
        ]);

        $this->actingAs($outsider)
            ->get(route('admin.attendance.pupil', ['pupil' => $this->pupil->id, 'year' => 2026, 'term' => 1]))
            ->assertStatus(403);

        $this->actingAs($outsider)
            ->get(route('admin.attendance.pupil.pdf', ['pupil' => $this->pupil->id, 'year' => 2026, 'term' => 1]))
            ->assertStatus(403);
    }

    public function test_term_dates_are_saved_per_school(): void
    {
        $payload = [
            'year' => 2026,
            'starts_on' => [1 => '2026-01-15', 2 => '2026-05-15', 3 => '2026-09-15'],
            'ends_on'   => [1 => '2026-04-15', 2 => '2026-08-15', 3 => '2026-12-15'],
        ];

        $this->actingAs($this->admin)
            ->put(route('term-dates.update'), $payload)
            ->assertRedirect(route('term-dates.index', ['year' => 2026]));

        $this->assertDatabaseHas('term_dates', [
            'school_id' => $this->school->id,
            'year' => 2026, 'term' => 1,
            'starts_on' => '2026-01-15 00:00:00',
            'ends_on'   => '2026-04-15 00:00:00',
        ]);

        // A different school is untouched.
        $this->assertDatabaseMissing('term_dates', ['school_id' => $this->otherSchool->id]);
    }

    public function test_overlapping_terms_are_rejected_without_partial_save(): void
    {
        TermDate::forSchool($this->school->id, 2026);

        $payload = [
            'year' => 2026,
            'starts_on' => [1 => '2026-01-15', 2 => '2026-04-01', 3 => '2026-09-15'],
            'ends_on'   => [1 => '2026-04-15', 2 => '2026-08-15', 3 => '2026-12-15'],
        ];

        $this->actingAs($this->admin)
            ->from(route('term-dates.index', ['year' => 2026]))
            ->put(route('term-dates.update'), $payload)
            ->assertSessionHasErrors('term');

        // Neither term 1 nor term 2 was modified.
        $this->assertDatabaseHas('term_dates', [
            'school_id' => $this->school->id, 'year' => 2026, 'term' => 2,
            'starts_on' => '2026-05-15 00:00:00',
        ]);
    }

    public function test_start_after_end_is_rejected(): void
    {
        $payload = [
            'year' => 2026,
            'starts_on' => [1 => '2026-06-01', 2 => '2026-05-15', 3 => '2026-09-15'],
            'ends_on'   => [1 => '2026-04-15', 2 => '2026-08-15', 3 => '2026-12-15'],
        ];

        $this->actingAs($this->admin)
            ->from(route('term-dates.index', ['year' => 2026]))
            ->put(route('term-dates.update'), $payload)
            ->assertSessionHasErrors('term');
    }
}
