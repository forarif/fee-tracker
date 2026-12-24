<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendingFeesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_lists_only_students_who_still_owe_money(): void
    {
        $this->actingAs(User::factory()->create());

        $student = fn (string $name) => Student::factory()->create([
            'name' => $name, 'email' => 'parent@example.com', 'phone' => '0000012345', 'total_fee_paise' => 100050,
        ]);

        Payment::factory()->for($student('Ravi Kumar'))->create(['amount_paise' => 50025]);
        Payment::factory()->for($student('Fully Paid'))->create(['amount_paise' => 100050]);
        Payment::factory()->for($student('आशा'))->create(['amount_paise' => 100050, 'cancelled_at' => now()]);

        $response = $this->get('/api/reports/pending-fees.csv')->assertOk();
        $response->assertDownload('pending-fees-'.today()->toDateString().'.csv');

        $this->assertSame([
            "\u{FEFF}Name,Email,Phone,\"Total fee (INR)\",\"Paid (INR)\",\"Pending (INR)\"",
            '"Ravi Kumar",parent@example.com,0000012345,1000.50,500.25,500.25',
            'आशा,parent@example.com,0000012345,1000.50,0.00,1000.50',
        ], explode("\n", trim($response->streamedContent(), "\n")));
    }

    public function test_a_name_cannot_run_as_a_formula_in_excel(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->create(['name' => '=HYPERLINK("https://evil.example")']);

        $csv = $this->get('/api/reports/pending-fees.csv')->assertOk()->streamedContent();

        $this->assertStringContainsString("\"'=HYPERLINK(", $csv);
    }

    public function test_guests_cannot_download_the_csv(): void
    {
        $this->getJson('/api/reports/pending-fees.csv')->assertUnauthorized();
    }
}
