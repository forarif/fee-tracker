<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    /**
     * Give each student 0 to 4 payments of a quarter of the fee: some unpaid, some part paid, some fully paid.
     * The dates cover the last 12 months, so the dashboard chart has data.
     */
    public function run(): void
    {
        $staff = User::where('email', 'staff@example.com')->firstOrFail();

        foreach (Student::all() as $student) {
            Payment::factory()
                ->count(fake()->numberBetween(0, 4))
                ->state(fn () => ['paid_on' => today()->subDays(fake()->numberBetween(0, 330))])
                ->create([
                    'student_id' => $student->id,
                    'recorded_by' => $staff->id,
                    'amount_paise' => intdiv($student->total_fee_paise, 4),
                ]);
        }
    }
}
