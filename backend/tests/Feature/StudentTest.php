<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_add_and_edit_a_student(): void
    {
        $this->actingAs(User::factory()->create());

        $data = [
            'name' => 'Ravi Kumar',
            'email' => 'ravi@example.com',
            'phone' => '0000012345',
            'total_fee_paise' => 2500050,
        ];

        $id = $this->postJson('/api/students', $data)
            ->assertCreated()
            ->assertJson(['data' => $data])
            ->json('data.id');

        $this->putJson("/api/students/{$id}", ['name' => 'Ravi K'] + $data)
            ->assertOk()
            ->assertJsonPath('data.name', 'Ravi K');

        $this->assertDatabaseHas('students', ['id' => $id, 'name' => 'Ravi K', 'total_fee_paise' => 2500050]);

        // Part of a paisa, a bad phone number and missing fields are all rejected.
        $this->putJson("/api/students/{$id}", ['phone' => '12 34', 'total_fee_paise' => 100.5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'total_fee_paise']);
    }

    public function test_only_admin_can_delete_a_student(): void
    {
        $student = Student::factory()->create();

        $this->actingAs(User::factory()->create())
            ->deleteJson("/api/students/{$student->id}")
            ->assertForbidden();

        $this->assertModelExists($student);

        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson("/api/students/{$student->id}")
            ->assertNoContent();

        $this->assertModelMissing($student);
    }

    public function test_a_missing_student_gives_a_404_without_class_names(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/students/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);
    }

    public function test_students_can_be_searched_and_are_paginated(): void
    {
        $this->actingAs(User::factory()->create());

        Student::factory()->create(['name' => 'Ravi Kumar', 'email' => 'first@example.com', 'phone' => '0000011111']);
        Student::factory()->create(['name' => 'Asha Patil', 'email' => 'second@example.com', 'phone' => '0000022222']);
        Student::factory()->count(10)->create([
            'name' => 'Zoya Khan', 'email' => 'other@example.com', 'phone' => '0000033333',
        ]);

        $names = fn (string $search) => $this->getJson('/api/students?search='.urlencode($search))
            ->assertOk()
            ->json('data.*.name');

        $this->assertSame(['Ravi Kumar'], $names('kumar'), 'any part of the name');
        $this->assertSame(['Asha Patil'], $names('second@'), 'start of the email');
        $this->assertSame([], $names('econd@'), 'middle of the email');
        $this->assertSame(['Ravi Kumar'], $names('0000011'), 'start of the phone');
        $this->assertSame([], $names('%'), 'a wildcard is a normal character');

        $this->getJson('/api/students')
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.name', 'Asha Patil')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/students?page=2')->assertJsonCount(2, 'data');
    }
}
