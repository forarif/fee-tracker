<?php

namespace App\Services\Reminders;

use App\Enums\ReminderLanguage;
use App\Enums\ReminderStatus;
use App\Jobs\WriteReminderDraft;
use App\Models\ReminderDraft;
use App\Models\Student;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReminderService
{
    public function latestFor(Student $student): ?ReminderDraft
    {
        return ReminderDraft::whereBelongsTo($student)->latest('id')->first();
    }

    public function request(Student $student, User $user, ReminderLanguage $language): ReminderDraft
    {
        $pending = $student->loadPaid()->pendingPaise();
        abort_if($pending === 0, 409, 'This student has no pending fees.');

        return DB::transaction(function () use ($student, $user, $language, $pending) {
            // Lock the user, so two quick clicks cannot both use the last draft of the day.
            User::lockForUpdate()->findOrFail($user->id);

            $limit = config('reminders.daily_limit');
            $today = ReminderDraft::where('requested_by', $user->id)->where('created_at', '>=', today())->count();
            abort_if($today >= $limit, 429, "You have used all {$limit} reminder drafts for today. Please try again tomorrow.");

            $draft = ReminderDraft::create([
                'student_id' => $student->id,
                'requested_by' => $user->id,
                'language' => $language,
                'status' => ReminderStatus::Queued,
                'amount_paise' => $pending,
            ]);

            WriteReminderDraft::dispatch($draft);

            // Load the default values of the database, such as 0 tokens.
            return $draft->refresh();
        });
    }

    /**
     * Save the final text that a person has read. Nothing is sent.
     */
    public function approve(ReminderDraft $draft, User $user, string $body): ReminderDraft
    {
        return DB::transaction(function () use ($draft, $user, $body) {
            $draft = ReminderDraft::lockForUpdate()->with('student')->findOrFail($draft->id);

            abort_if($draft->status !== ReminderStatus::Ready, 409, 'This draft cannot be approved.');
            abort_if(
                $draft->student->loadPaid()->pendingPaise() !== $draft->amount_paise,
                409,
                'The pending fee has changed since this draft was written. Please write a new one.',
            );

            $amount = Money::format($draft->amount_paise);

            if (! str_contains($body, $amount)) {
                throw ValidationException::withMessages(['body' => "Keep the pending amount {$amount} in the message."]);
            }

            $draft->update([
                'body' => $body,
                'status' => ReminderStatus::Approved,
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);

            return $draft;
        });
    }
}
