<?php

namespace App\Jobs;

use App\Mail\PaymentReceiptMail;
use App\Models\Payment;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Queued only after the database commit, so a receipt is never sent for a payment that was rolled back.
 */
class SendPaymentReceipt implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> Seconds to wait before each retry. */
    public array $backoff = [10, 60];

    public function __construct(public readonly Payment $payment) {}

    public function handle(): void
    {
        // The payment may have been cancelled while this job was waiting in the queue.
        if ($this->payment->cancelled_at !== null) {
            return;
        }

        Mail::to($this->payment->student->email)->send(new PaymentReceiptMail($this->payment));
    }
}
