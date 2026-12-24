<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['name' => 'Demo Staff']));
        $this->student = Student::factory()->create(['total_fee_paise' => 100000]);
    }

    public function test_payment_updates_paid_and_pending_balance(): void
    {
        $this->pay(30050)
            ->assertCreated()
            ->assertJson(['data' => [
                'amount_paise' => 30050,
                'paid_on' => today()->toDateString(),
                'method' => 'upi',
                'recorded_by' => 'Demo Staff',
            ]]);

        $balance = ['total_fee_paise' => 100000, 'paid_paise' => 30050, 'pending_paise' => 69950];

        $this->getJson("/api/students/{$this->student->id}")->assertJson(['data' => $balance]);
        $this->getJson('/api/students')->assertJson(['data' => [$balance]]);
        $this->getJson("/api/students/{$this->student->id}/payments")->assertJsonCount(1, 'data');
    }

    public function test_payment_cannot_be_more_than_the_pending_balance(): void
    {
        $this->pay(60000)->assertCreated();

        $this->pay(40001)->assertUnprocessable()->assertJsonValidationErrors('amount_paise');
        $this->assertDatabaseCount('payments', 1);

        // Exactly the pending balance is fine. After that, nothing more can be paid.
        $this->pay(40000)->assertCreated();
        $this->pay(1)->assertUnprocessable();
    }

    public function test_invalid_payments_are_rejected(): void
    {
        // Ten minutes past midnight in India, when it is still the day before in UTC.
        $this->travelTo(Carbon::parse('2026-12-25 00:10', 'Asia/Kolkata'));

        $this->pay(0, '2026-12-25')->assertJsonValidationErrors('amount_paise');
        $this->pay(-100, '2026-12-25')->assertJsonValidationErrors('amount_paise');
        $this->pay(100, '2026-12-26')->assertJsonValidationErrors('paid_on');
        $this->pay(100, '2026-12-25', 'cheque')->assertJsonValidationErrors('method');
        $this->assertDatabaseCount('payments', 0);

        $this->pay(100, '2026-12-25')->assertCreated();
    }

    public function test_money_already_paid_is_protected(): void
    {
        Payment::factory()->for($this->student)->create(['amount_paise' => 50000]);

        $edit = fn (int $fee) => $this->putJson("/api/students/{$this->student->id}", [
            'name' => 'Ravi Kumar', 'email' => 'ravi@example.com', 'phone' => '0000012345', 'total_fee_paise' => $fee,
        ]);

        $edit(49999)->assertUnprocessable()->assertJsonValidationErrors('total_fee_paise');
        $edit(50000)->assertOk()->assertJsonPath('data.pending_paise', 0);

        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson("/api/students/{$this->student->id}")
            ->assertConflict();

        $this->assertModelExists($this->student);
    }

    private function pay(int $paise, ?string $date = null, string $method = 'upi')
    {
        return $this->postJson("/api/students/{$this->student->id}/payments", [
            'amount_paise' => $paise,
            'paid_on' => $date ?? today()->toDateString(),
            'method' => $method,
        ]);
    }
}
