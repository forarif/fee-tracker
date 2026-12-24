<?php

namespace App\Jobs;

use App\Contracts\ReminderWriter;
use App\Enums\ReminderStatus;
use App\Exceptions\ReminderFailed;
use App\Models\ReminderDraft;
use App\Services\Reminders\ReminderTemplate;
use App\Support\FirstName;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class WriteReminderDraft implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> Seconds to wait before each retry. */
    public array $backoff = [5, 30];

    /** Longer than the API timeout, and shorter than "retry_after" in config/queue.php. */
    public int $timeout = 60;

    public bool $failOnTimeout = true;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly ReminderDraft $draft) {}

    public function handle(ReminderWriter $writer): void
    {
        $draft = $this->draft;

        try {
            $reply = $writer->write(FirstName::from($draft->student->name), $draft->language);
            // Before the check, because a text that we reject costs money too.
            $draft->logUsage($reply);

            $draft->update([
                'body' => ReminderTemplate::fill($reply->template, $draft->language, $draft->amount_paise),
                'status' => ReminderStatus::Ready,
            ]);
        } catch (ReminderFailed $exception) {
            if ($exception->canRetry) {
                throw $exception;
            }

            $this->fail($exception);
        }
    }

    /**
     * Runs once, after the last try.
     */
    public function failed(?Throwable $exception): void
    {
        $this->draft->update([
            'status' => ReminderStatus::Failed,
            'error' => $exception instanceof ReminderFailed
                ? $exception->getMessage()
                : 'The draft could not be written. Please try again.',
        ]);
    }
}
