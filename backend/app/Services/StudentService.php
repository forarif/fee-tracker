<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentService
{
    private const PER_PAGE = 10;

    /**
     * @return LengthAwarePaginator<int, Student>
     */
    public function list(?string $search): LengthAwarePaginator
    {
        return Student::query()
            ->withPaid()
            ->when($search, fn ($query, string $search) => $query->search($search))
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
        return Student::create($data)->loadPaid();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data) {
            // The same lock as recording a payment, so the fee and the paid amount cannot change together.
            $student = Student::lockForUpdate()->findOrFail($student->id)->loadPaid();

            if ($data['total_fee_paise'] < $student->paidPaise()) {
                throw ValidationException::withMessages([
                    'total_fee_paise' => 'The total fee cannot be less than the amount already paid.',
                ]);
            }

            $student->update($data);

            return $student;
        });
    }

    public function delete(Student $student): void
    {
        DB::transaction(function () use ($student) {
            $student = Student::lockForUpdate()->findOrFail($student->id);

            abort_if($student->payments()->exists(), 409, 'A student with payments cannot be deleted.');

            $student->delete();
        });
    }
}
