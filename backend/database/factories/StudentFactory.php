<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake('en_IN')->name(),
            'email' => fake()->unique()->safeEmail(),
            // Real Indian mobile numbers never start with 0, so these belong to nobody.
            'phone' => fake()->unique()->numerify('00000#####'),
            // Rs 10,000 to Rs 60,000, in paise.
            'total_fee_paise' => fake()->numberBetween(10, 60) * 1000 * 100,
        ];
    }
}
