<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Jobs\SendPaymentReceipt;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * @return Collection<int, Payment>
     */
    public function listFor(Student $student): Collection
    {
        return $student->payments()
            ->with(['recorder', 'cancellation.user'])
            ->latest('paid_on')
            ->latest('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Student $student, User $recorder, array $data): Payment
    {
        return DB::transaction(function () use ($student, $recorder, $data) {
            // Lock the student first, so two payments cannot both use the same pending balance.
            // The second one waits here, then reads the balance left by the first.
            $student = Student::lockForUpdate()->findOrFail($student->id)->loadPaid();

            // If the first answer was lost, the same request comes again. Return the saved payment, do not add another.
            if ($saved = Payment::firstWhere('request_id', $data['request_id'])) {
                $isSamePayment = $saved->student_id === $student->id && $saved->amount_paise === $data['amount_paise'];
                abort_unless($isSamePayment, 409, 'This payment was already saved with other details. Reload the page to see it.');

                return $saved;
            }

            if ($data['amount_paise'] > $student->pendingPaise()) {
                throw ValidationException::withMessages([
                    'amount_paise' => 'The payment cannot be more than the pending balance.',
                ]);
            }

            $payment = $student->payments()->make($data);
            $payment->recorder()->associate($recorder);
            $payment->save();

            // Waits for the commit, see the job class.
            SendPaymentReceipt::dispatch($payment);

            return $payment;
        });
    }

    /**
     * The payment is kept and marked as cancelled. The balance corrects itself, because it is always calculated.
     */
    public function cancel(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            // The same lock as recording a payment, so the balance cannot change halfway.
            Student::lockForUpdate()->findOrFail($payment->student_id);
            $payment->refresh();

            abort_if($payment->cancelled_at !== null, 409, 'This payment is already cancelled.');

            $payment->forceFill(['cancelled_at' => now()])->save();

            AuditLog::create([
                'user_id' => $admin->id,
                'payment_id' => $payment->id,
                'action' => AuditAction::PaymentCancelled,
                'reason' => $reason,
            ]);

            return $payment->load('recorder', 'cancellation.user');
        });
    }
}
