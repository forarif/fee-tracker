<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StudentService
{
    private const PER_PAGE = 10;

    /**
     * @return LengthAwarePaginator<int, Student>
     */
    public function list(?string $search): LengthAwarePaginator
    {
        return Student::query()
            ->when($search !== null, fn ($query) => $query->search($search))
            ->orderBy('name')
            // Names can repeat, so the ID keeps the page order stable.
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Student
    {
        return Student::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Student $student, array $data): Student
    {
        $student->update($data);

        return $student;
    }

    public function delete(Student $student): void
    {
        $student->delete();
    }
}
