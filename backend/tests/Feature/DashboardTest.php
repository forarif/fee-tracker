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

    public function test_dashboard_shows_correct_totals(): void
    {
        // Ten minutes into the new year in India, when it is still December in UTC.
        $this->travelTo(Carbon::parse('2027-01-01 00:10', 'Asia/Kolkata'));
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/dashboard')->assertOk()->assertExactJson(['data' => [
            'total_students' => 0,
            'collected_this_month_paise' => 0,
            'total_pending_paise' => 0,
        ]]);

        [$ravi, $asha] = Student::factory()->count(2)->create(['total_fee_paise' => 100000]);
        Payment::factory()->for($ravi)->create(['amount_paise' => 10050, 'paid_on' => '2027-01-01']);
        Payment::factory()->for($asha)->create(['amount_paise' => 20000, 'paid_on' => '2026-12-31']);
        Payment::factory()->for($asha)->create(['amount_paise' => 30000, 'paid_on' => '2026-01-15']);

        $this->getJson('/api/dashboard')->assertExactJson(['data' => [
            'total_students' => 2,
            'collected_this_month_paise' => 10050,
            'total_pending_paise' => 139950,
        ]]);
    }
}
