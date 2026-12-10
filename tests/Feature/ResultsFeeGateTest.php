<?php

namespace Tests\Feature;

use App\Jobs\SendResultsSmsJob;
use App\Models\ClassModel;
use App\Models\ExamResult;
use App\Models\ParentModel;
use App\Models\Payment;
use App\Models\Pupil;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Results are a fee-cleared privilege:
 *  - an owing parent gets 403 and never sees a mark,
 *  - a cleared parent gets the results page,
 *  - the PDF export is closed to owing parents,
 *  - the bulk SMS run silently skips owing pupils.
 */
class ResultsFeeGateTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private ClassModel $class;
    private Pupil $cleared;
    private Pupil $owing;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::create([
            'first_name' => 'Owner', 'last_name' => 'Alpha',
            'phone_number' => '260970000000',
            'user_type' => 'admin',
            'password' => bcrypt('secret'),
        ]);

        $this->school = School::create([
            'name' => 'Alpha Primary', 'address' => 'Lusaka', 'owner_id' => $owner->id,
        ]);

        $this->class = ClassModel::create([
            'name'      => 'Grade 4',
            'school_id' => $this->school->id,
        ]);

        $subject = Subject::create([
            'name'      => 'Mathematics',
            'school_id' => $this->school->id,
        ]);

        $this->cleared = $this->makePupil('Chipo', 'Cleared', $subject->id);
        $this->owing   = $this->makePupil('Bwalya', 'Owing', $subject->id);

        ParentModel::create([
            'first_name' => 'Mary', 'last_name' => 'Cleared',
            'phone'      => '260970000001', 'pupil_id' => $this->cleared->id,
            'school_id'  => $this->school->id,
        ]);
        ParentModel::create([
            'first_name' => 'John', 'last_name' => 'Owing',
            'phone'      => '260970000002', 'pupil_id' => $this->owing->id,
            'school_id'  => $this->school->id,
        ]);

        // Cleared: 1000 billed, 1000 paid.
        Payment::create([
            'amount' => 1000, 'amount_paid' => 1000, 'type' => 'School Fees',
            'school_id' => $this->school->id, 'pupil_id' => $this->cleared->id,
            'term' => 'Term 1', 'balance' => 0,
        ]);

        // Owing: 600 still outstanding.
        Payment::create([
            'amount' => 1000, 'amount_paid' => 400, 'type' => 'School Fees',
            'school_id' => $this->school->id, 'pupil_id' => $this->owing->id,
            'term' => 'Term 1', 'balance' => 600,
        ]);
    }

    /**
     * Net position must be used: a credit row has to offset an unpaid one,
     * otherwise an over-paid parent is locked out of their child's results.
     */
    public function test_credit_offsets_an_unpaid_term_and_results_stay_visible(): void
    {
        $subject = Subject::first();
        $pupil = $this->makePupil('Mutale', 'Offset', $subject->id);

        Payment::create([
            'amount' => 1000, 'amount_paid' => 400, 'type' => 'School Fees',
            'school_id' => $this->school->id, 'pupil_id' => $pupil->id,
            'term' => 'Term 1', 'balance' => 600,
        ]);
        Payment::create([
            'amount' => 600, 'amount_paid' => 1200, 'type' => 'School Fees',
            'school_id' => $this->school->id, 'pupil_id' => $pupil->id,
            'term' => 'Term 2', 'balance' => -600,
        ]);

        $this->assertEqualsWithDelta(0.0, $pupil->fresh()->outstandingBalance(), 0.001);

        $response = $this->asParent($pupil)->get(route('parent.results', $pupil->id));
        $response->assertOk();
        $response->assertSee('Mathematics');
    }

    private function makePupil(string $first, string $last, int $subjectId): Pupil
    {
        $pupil = Pupil::create([
            'first_name'    => $first,
            'last_name'     => $last,
            'gender'        => 'F',
            'religion'      => 'Christian',
            'date_of_birth' => '2014-04-12',
            'school_id'     => $this->school->id,
            'class_id'      => $this->class->id,
        ]);

        ExamResult::create([
            'term'             => 'Term 1',
            'mid_term_mark'    => 80,
            'end_of_term_mark' => 90,
            'subject_id'       => $subjectId,
            'pupil_id'         => $pupil->id,
        ]);

        return $pupil;
    }

    private function asParent(Pupil $pupil): self
    {
        return $this->withSession([
            'otp_verified'   => true,
            'otp_pupil_ids'  => [$pupil->id],
            'current_parent' => ParentModel::where('pupil_id', $pupil->id)->first(),
        ]);
    }

    public function test_owing_parent_is_locked_out_and_no_marks_are_rendered(): void
    {
        $response = $this->asParent($this->owing)->get(route('parent.results', $this->owing->id));

        $response->assertStatus(403);
        $response->assertSee('Results unavailable');
        $response->assertSee('600.00');
        $response->assertDontSee('Mathematics');
        $response->assertDontSee('Term 1');

        $cacheControl = $response->headers->get('Cache-Control', '');
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_cleared_parent_sees_results(): void
    {
        $response = $this->asParent($this->cleared)->get(route('parent.results', $this->cleared->id));

        $response->assertOk();
        $response->assertSee('Mathematics');
        $response->assertDontSee('Results unavailable');
    }

    public function test_owing_parent_cannot_export_the_pdf(): void
    {
        $response = $this->asParent($this->owing)
            ->get(route('examResults.exportPdf', ['pupil' => $this->owing->id, 'term' => 'Term 1']));

        $response->assertStatus(403);
    }

    public function test_cleared_parent_can_export_the_pdf(): void
    {
        $response = $this->asParent($this->cleared)
            ->get(route('examResults.exportPdf', ['pupil' => $this->cleared->id, 'term' => 'Term 1']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_bulk_sms_skips_pupils_with_a_balance(): void
    {
        Queue::fake();

        $admin = User::create([
            'first_name'    => 'Admin', 'last_name' => 'User',
            'phone_number'  => '260970000009',
            'user_type'     => 'admin',
            'school_id'     => $this->school->id,
            'password'      => bcrypt('secret'),
        ]);

        $response = $this->actingAs($admin)->post(route('results.sendSms'), ['term' => 'Term 1']);

        $response->assertRedirect();
        $response->assertSessionHas('success', function ($message) {
            return str_contains($message, '1 pupil(s) were withheld');
        });

        // Only the cleared pupil's parent gets an SMS.
        Queue::assertPushed(SendResultsSmsJob::class, 1);
    }

    public function test_only_admin_or_secretary_can_trigger_the_bulk_sms(): void
    {
        Queue::fake();

        $teacher = User::create([
            'first_name'   => 'Tom', 'last_name' => 'Teacher',
            'phone_number' => '260970000008',
            'user_type'    => 'teacher',
            'school_id'    => $this->school->id,
            'password'     => bcrypt('secret'),
        ]);

        $this->actingAs($teacher)
            ->post(route('results.sendSms'), ['term' => 'Term 1'])
            ->assertStatus(403);

        Queue::assertNothingPushed();
    }
}
