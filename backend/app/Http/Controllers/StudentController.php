<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListStudentsRequest;
use App\Http\Requests\SaveStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StudentController extends Controller
{
    public function __construct(private readonly StudentService $students) {}

    public function index(ListStudentsRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Student::class);

        return StudentResource::collection($this->students->list($request->validated('search')));
    }

    public function store(SaveStudentRequest $request): StudentResource
    {
        Gate::authorize('create', Student::class);

        return new StudentResource($this->students->create($request->validated()));
    }

    public function show(Student $student): StudentResource
    {
        Gate::authorize('view', $student);

        return new StudentResource($student->loadPaid());
    }

    public function update(SaveStudentRequest $request, Student $student): StudentResource
    {
        Gate::authorize('update', $student);

        return new StudentResource($this->students->update($student, $request->validated()));
    }

    public function destroy(Student $student): Response
    {
        Gate::authorize('delete', $student);

        $this->students->delete($student);

        return response()->noContent();
    }
}
