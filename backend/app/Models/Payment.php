<?php

namespace App\Models;

use App\Enums\AuditAction;
use App\Enums\PaymentMethod;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property-read Student $student
 * @property-read User $recorder
 */
#[Fillable(['amount_paise', 'paid_on', 'method', 'request_id'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'paid_on' => 'date',
            'method' => PaymentMethod::class,
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * The log entry that says who cancelled this payment, when and why.
     *
     * @return HasOne<AuditLog, $this>
     */
    public function cancellation(): HasOne
    {
        return $this->hasOne(AuditLog::class)->where('action', AuditAction::PaymentCancelled);
    }

    /**
     * Every total must use this, so a cancelled payment is never counted as money.
     *
     * @param  Builder<Payment>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    public function receiptNumber(): string
    {
        return sprintf('RCPT-%06d', $this->id);
    }

    /**
     * The balance right after this payment, so a delayed receipt is not changed by later payments.
     */
    public function pendingAfterPaise(): int
    {
        $paid = self::active()->where('student_id', $this->student_id)->where('id', '<=', $this->id)->sum('amount_paise');

        return $this->student->total_fee_paise - (int) $paid;
    }
}
