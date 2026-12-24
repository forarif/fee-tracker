<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ten minutes into the new year in India, when it is still December in UTC.
        $this->travelTo(Carbon::parse('2027-01-01 00:10', 'Asia/Kolkata'));
        $this->actingAs(User::factory()->create());
    }

    public function test_dashboard_is_all_zero_without_data(): void
    {
        $data = $this->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertSame([0, 0, 0], [$data['total_students'], $data['collected_this_month_paise'], $data['total_pending_paise']]);
        $this->assertSame(array_fill(0, 12, 0), array_column($data['monthly_collection'], 'amount_paise'));
    }

    public function test_dashboard_shows_correct_totals_and_months(): void
    {
        [$ravi, $asha] = Student::factory()->count(2)->create(['total_fee_paise' => 100000]);
        Payment::factory()->for($ravi)->create(['amount_paise' => 10050, 'paid_on' => '2027-01-01']);
        Payment::factory()->for($asha)->create(['amount_paise' => 20000, 'paid_on' => '2026-12-31']);
        Payment::factory()->for($asha)->create(['amount_paise' => 5000, 'paid_on' => '2026-12-01']);
        Payment::factory()->for($asha)->create(['amount_paise' => 30000, 'paid_on' => '2026-02-01']);
        // Too old for the chart, but it still lowers the pending total.
        Payment::factory()->for($asha)->create(['amount_paise' => 1000, 'paid_on' => '2026-01-31']);
        Payment::factory()->for($ravi)->create(['amount_paise' => 7000, 'paid_on' => '2026-12-15', 'cancelled_at' => now()]);

        $data = $this->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertSame(2, $data['total_students']);
        $this->assertSame(10050, $data['collected_this_month_paise']);
        $this->assertSame(133950, $data['total_pending_paise']);

        $months = array_column($data['monthly_collection'], 'amount_paise', 'month');
        $this->assertCount(12, $months);
        $this->assertSame('2026-02', array_key_first($months));
        $this->assertSame(
            ['2026-02' => 30000, '2026-12' => 25000, '2027-01' => 10050],
            array_filter($months),
        );
    }
}
