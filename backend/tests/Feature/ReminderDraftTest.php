<?php

namespace Tests\Feature;

use App\Contracts\ReminderWriter;
use App\Enums\ReminderLanguage;
use App\Enums\ReminderStatus;
use App\Exceptions\ReminderFailed;
use App\Jobs\WriteReminderDraft;
use App\Models\Payment;
use App\Models\ReminderDraft;
use App\Models\Student;
use App\Models\User;
use App\Services\Reminders\ReminderReply;
use App\Services\Reminders\SampleReminderWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeReminderWriter;
use Tests\TestCase;

class ReminderDraftTest extends TestCase
{
    use RefreshDatabase;

    private const TEXT = 'Dear Ravi, a fee of {amount} is still pending. Thank you.';

    private Student $student;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->staff = User::factory()->create();
        $this->student = Student::factory()->create([
            'name' => 'Ravi Kumar', 'email' => 'ravi@example.com', 'phone' => '0000012345', 'total_fee_paise' => 1500050,
        ]);
        Payment::factory()->for($this->student)->create(['amount_paise' => 250000]);
        $this->actingAs($this->staff);
    }

    public function test_staff_gets_a_draft_with_the_real_amount_and_approves_it(): void
    {
        Mail::fake();

        $this->ask()->assertAccepted()->assertJson(['data' => ['status' => 'queued', 'body' => null, 'amount_paise' => 1250050]]);
        Queue::assertPushedTimes(WriteReminderDraft::class, 1);

        $fake = $this->runJobWith(new ReminderReply(self::TEXT, 'claude-opus-5-6', 400, 150));

        // Only the first name and the language are given to the AI.
        $this->assertSame([['Ravi', ReminderLanguage::English]], $fake->calls);

        // 400 tokens at $4 and 150 at $20 per million cost $0.0046.
        $this->draft()->assertJson(['data' => [
            'status' => 'ready',
            'body' => 'Dear Ravi, a fee of ₹12,500.50 is still pending. Thank you.',
            'is_sample' => false,
            'input_tokens' => 400,
            'output_tokens' => 150,
            'cost_micro_usd' => 4600,
        ]]);

        $this->approve('Hello Ravi, please pay ₹12,500.50 this week.')
            ->assertOk()
            ->assertJson(['data' => ['status' => 'approved', 'body' => 'Hello Ravi, please pay ₹12,500.50 this week.']]);

        $draft = ReminderDraft::sole();
        $this->assertSame($this->staff->id, $draft->approved_by);
        $this->assertNotNull($draft->approved_at);

        Mail::assertNothingOutgoing();
        $this->approve('₹12,500.50 again')->assertConflict();
    }

    public function test_a_draft_must_keep_the_amount_and_match_the_current_balance(): void
    {
        $this->ask()->assertAccepted();
        $this->approve('Not written yet ₹12,500.50')->assertConflict();
        $this->runJobWith(new ReminderReply(self::TEXT, 'claude-opus-5-6', 400, 150));

        $this->approve('Dear Ravi, please pay ₹1,250.05.')->assertUnprocessable()->assertJsonValidationErrors('body');

        // The student pays while the draft is open, so the amount in it is now wrong.
        Payment::factory()->for($this->student)->create(['amount_paise' => 100000]);
        $this->approve('Dear Ravi, please pay ₹12,500.50.')->assertConflict();

        $this->assertSame(ReminderStatus::Ready, ReminderDraft::sole()->status);
    }

    public function test_every_try_is_paid_for_and_a_bad_text_is_never_shown(): void
    {
        $this->ask()->assertAccepted();
        $job = new WriteReminderDraft(ReminderDraft::sole());
        $bad = new ReminderReply('Please pay five thousand, not {amount}.', 'claude-opus-5-6', 400, 150);
        $fake = new FakeReminderWriter($bad, $bad);

        for ($try = 1; $try <= 2; $try++) {
            try {
                $job->handle($fake);
                $this->fail('The bad text was accepted.');
            } catch (ReminderFailed $exception) {
                $this->assertTrue($exception->canRetry);
            }
        }

        $job->failed($exception);

        $this->draft()->assertJson(['data' => [
            'status' => 'failed',
            'body' => null,
            'error' => 'The AI wrote a text that did not pass our checks. Please try again.',
            'input_tokens' => 800,
            'output_tokens' => 300,
            'cost_micro_usd' => 9200,
        ]]);
    }

    public function test_a_problem_that_cannot_be_solved_by_waiting_is_not_tried_again(): void
    {
        $this->ask()->assertAccepted();
        $job = (new WriteReminderDraft(ReminderDraft::sole()))->withFakeQueueInteractions();

        $job->handle(new FakeReminderWriter(ReminderFailed::permanent('The AI service did not accept the API key.')));

        $job->assertFailed();
    }

    public function test_an_unknown_error_is_not_shown_to_staff(): void
    {
        $this->ask()->assertAccepted();

        (new WriteReminderDraft(ReminderDraft::sole()))->failed(new \RuntimeException('SQL password is wrong'));

        $this->draft()->assertJsonPath('data.error', 'The draft could not be written. Please try again.');
    }

    public function test_each_user_has_a_daily_limit(): void
    {
        config(['reminders.daily_limit' => 2]);

        $this->ask()->assertAccepted();
        $this->ask()->assertAccepted();
        $this->ask()->assertTooManyRequests()
            ->assertJsonPath('message', 'You have used all 2 reminder drafts for today. Please try again tomorrow.');
        Queue::assertPushedTimes(WriteReminderDraft::class, 2);

        $this->actingAs(User::factory()->create());
        $this->ask()->assertAccepted();

        $this->actingAs($this->staff)->travelTo(today()->addDay());
        $this->ask()->assertAccepted();
    }

    public function test_a_draft_needs_a_pending_fee_and_a_known_language(): void
    {
        $this->ask('fr')->assertUnprocessable()->assertJsonValidationErrors('language');

        Payment::factory()->for($this->student)->create(['amount_paise' => 1250050]);
        $this->ask()->assertConflict();

        Queue::assertNothingPushed();
        $this->draft()->assertExactJson(['data' => null]);
    }

    public function test_without_an_api_key_the_app_uses_a_marked_sample(): void
    {
        $this->assertInstanceOf(SampleReminderWriter::class, $this->app->make(ReminderWriter::class));

        foreach (['en' => 'Dear Ravi,', 'hi' => 'प्रिय Ravi,'] as $language => $greeting) {
            $this->ask($language)->assertAccepted();
            (new WriteReminderDraft(ReminderDraft::latest('id')->firstOrFail()))->handle($this->app->make(ReminderWriter::class));

            $data = $this->draft()->assertJson(['data' => [
                'status' => 'ready', 'is_sample' => true, 'input_tokens' => 0, 'cost_micro_usd' => 0,
            ]])->json('data');

            $this->assertStringStartsWith($greeting, $data['body']);
            $this->assertStringContainsString('₹12,500.50', $data['body']);
        }
    }

    private function runJobWith(ReminderReply $reply): FakeReminderWriter
    {
        $fake = new FakeReminderWriter($reply);
        (new WriteReminderDraft(ReminderDraft::sole()))->handle($fake);

        return $fake;
    }

    /**
     * @return TestResponse<Response>
     */
    private function ask(string $language = 'en'): TestResponse
    {
        return $this->postJson("/api/students/{$this->student->id}/reminder-drafts", ['language' => $language]);
    }

    /**
     * @return TestResponse<Response>
     */
    private function draft(): TestResponse
    {
        return $this->getJson("/api/students/{$this->student->id}/reminder-draft")->assertOk();
    }

    /**
     * @return TestResponse<Response>
     */
    private function approve(string $body): TestResponse
    {
        return $this->postJson('/api/reminder-drafts/'.ReminderDraft::sole()->id.'/approve', ['body' => $body]);
    }
}
