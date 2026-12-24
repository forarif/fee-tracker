<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReceipt;
use App\Mail\PaymentReceiptMail;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_is_queued_only_when_the_payment_is_saved(): void
    {
        Queue::fake();
        $student = Student::factory()->create(['total_fee_paise' => 100000]);
        $this->actingAs(User::factory()->create());

        $pay = fn (int $paise) => $this->postJson("/api/students/{$student->id}/payments", [
            'amount_paise' => $paise, 'paid_on' => today()->toDateString(), 'method' => 'cash',
            'request_id' => (string) Str::uuid(),
        ]);

        $pay(100001)->assertUnprocessable();
        Queue::assertNothingPushed();

        $id = $pay(40000)->assertCreated()->json('data.id');
        Queue::assertPushedTimes(SendPaymentReceipt::class, 1);
        Queue::assertPushed(SendPaymentReceipt::class, fn ($job) => $job->payment->id === $id);
    }

    public function test_receipt_email_shows_the_amount_and_the_balance_after_that_payment(): void
    {
        Mail::fake();
        $student = Student::factory()->create(['email' => 'ravi@example.com', 'total_fee_paise' => 20000000]);
        $payment = Payment::factory()->for($student)->create(['amount_paise' => 12345650]);

        // A later payment must not change the balance on the first receipt.
        Payment::factory()->for($student)->create(['amount_paise' => 100000]);

        SendPaymentReceipt::dispatchSync($payment);

        Mail::assertSent(PaymentReceiptMail::class, function (PaymentReceiptMail $mail) use ($payment) {
            $mail->assertHasSubject('Payment receipt '.$payment->receiptNumber());
            $mail->assertSeeInHtml('₹1,23,456.50');
            $mail->assertSeeInHtml('₹76,543.50');

            return $mail->hasTo('ravi@example.com');
        });
    }

    public function test_a_name_cannot_put_a_link_or_html_in_the_email(): void
    {
        $student = Student::factory()->create(['name' => 'Ravi [Pay here](https://evil.example) <img src=x>']);
        $html = (new PaymentReceiptMail(Payment::factory()->for($student)->create()))->render();

        $this->assertStringContainsString('Pay here', $html);
        $this->assertStringNotContainsString('href="https://evil.example"', $html);
        $this->assertStringNotContainsString('<img src=x>', $html);
    }
}
