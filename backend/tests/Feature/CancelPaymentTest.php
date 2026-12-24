<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReceipt;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use LogicException;
use Tests\TestCase;

class CancelPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private Payment $payment;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Demo Admin']);
        $this->student = Student::factory()->create(['total_fee_paise' => 100000]);
        Payment::factory()->for($this->student)->create(['amount_paise' => 30000]);
        $this->payment = Payment::factory()->for($this->student)->create(['amount_paise' => 70000]);
    }

    public function test_admin_can_cancel_a_payment_and_every_total_is_corrected(): void
    {
        $this->freezeSecond();
        $this->actingAs($this->admin);

        $cancellation = [
            'cancelled_by' => 'Demo Admin',
            'cancelled_at' => now()->toIso8601String(),
            'reason' => 'Entered for the wrong student',
        ];

        $this->cancel('Entered for the wrong student')->assertOk()->assertJsonPath('data.cancellation', $cancellation);

        // The payment is still listed, with who, when and why.
        $this->getJson("/api/students/{$this->student->id}/payments")
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $this->payment->id)
            ->assertJsonPath('data.0.cancellation', $cancellation)
            ->assertJsonPath('data.1.cancellation', null);

        $balance = ['paid_paise' => 30000, 'pending_paise' => 70000];
        $this->getJson("/api/students/{$this->student->id}")->assertJson(['data' => $balance]);
        $this->getJson('/api/students')->assertJson(['data' => [$balance]]);
        $this->getJson('/api/dashboard')->assertJson(['data' => [
            'collected_this_month_paise' => 30000,
            'total_pending_paise' => 70000,
        ]]);
    }

    public function test_staff_cannot_cancel_a_payment(): void
    {
        $this->actingAs(User::factory()->create());

        $this->cancel('Entered for the wrong student')->assertForbidden();

        $this->assertNull($this->payment->refresh()->cancelled_at);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_reason_is_required_and_a_payment_is_cancelled_only_once(): void
    {
        $this->actingAs($this->admin);

        $this->cancel('   ')->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->cancel('Wrong amount')->assertOk();
        $this->cancel('Wrong amount')->assertConflict();

        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->admin->id,
            'payment_id' => $this->payment->id,
            'action' => 'payment.cancelled',
            'reason' => 'Wrong amount',
        ]);
    }

    public function test_no_receipt_is_sent_for_a_payment_cancelled_while_the_email_was_waiting(): void
    {
        Mail::fake();
        $this->actingAs($this->admin);
        $this->cancel('Wrong amount')->assertOk();

        SendPaymentReceipt::dispatchSync($this->payment->refresh());

        Mail::assertNothingSent();
    }

    public function test_an_audit_log_entry_cannot_be_changed(): void
    {
        $this->actingAs($this->admin);
        $this->cancel('Wrong amount')->assertOk();

        $this->expectException(LogicException::class);
        AuditLog::firstOrFail()->update(['reason' => 'Something else']);
    }

    /**
     * @return TestResponse<Response>
     */
    private function cancel(string $reason): TestResponse
    {
        return $this->postJson("/api/payments/{$this->payment->id}/cancel", ['reason' => $reason]);
    }
}
