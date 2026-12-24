<?php

namespace App\Http\Controllers;

use App\Enums\ReminderLanguage;
use App\Http\Requests\ApproveReminderDraftRequest;
use App\Http\Requests\StoreReminderDraftRequest;
use App\Http\Resources\ReminderDraftResource;
use App\Models\ReminderDraft;
use App\Models\Student;
use App\Services\Reminders\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ReminderDraftController extends Controller
{
    public function __construct(private readonly ReminderService $reminders) {}

    /**
     * The newest draft of the student, or null. The React app asks again while the status is "queued".
     */
    public function show(Student $student): JsonResponse
    {
        Gate::authorize('viewAny', ReminderDraft::class);

        $draft = $this->reminders->latestFor($student);

        return response()->json(['data' => $draft === null ? null : new ReminderDraftResource($draft)]);
    }

    public function store(StoreReminderDraftRequest $request, Student $student): JsonResponse
    {
        Gate::authorize('create', ReminderDraft::class);

        $draft = $this->reminders->request($student, $request->user(), $request->enum('language', ReminderLanguage::class));

        // 202 means accepted, but not finished: a worker writes the text.
        return (new ReminderDraftResource($draft))->response()->setStatusCode(202);
    }

    public function approve(ApproveReminderDraftRequest $request, ReminderDraft $draft): ReminderDraftResource
    {
        Gate::authorize('approve', $draft);

        return new ReminderDraftResource(
            $this->reminders->approve($draft, $request->user(), $request->validated('body')),
        );
    }
}
