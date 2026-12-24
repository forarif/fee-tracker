<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'recorded_by' => User::factory(),
            'amount_paise' => 100000,
            'paid_on' => today(),
            'request_id' => fake()->uuid(),
            'method' => fake()->randomElement(PaymentMethod::cases()),
        ];
    }
}
