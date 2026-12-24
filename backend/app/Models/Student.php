<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read int|string|null $paid_paise Added by withPaid() and loadPaid(). MySQL returns a sum as text.
 */
#[Fillable(['name', 'email', 'phone', 'total_fee_paise'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['total_fee_paise' => 'integer'];
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Add "paid_paise" to every student in the same query, so a list has no N+1 problem.
     *
     * @param  Builder<Student>  $query
     */
    public function scopeWithPaid(Builder $query): void
    {
        $query->withSum(['payments as paid_paise' => fn ($payments) => $payments->active()], 'amount_paise');
    }

    /**
     * Load "paid_paise" for this one student.
     */
    public function loadPaid(): static
    {
        return $this->loadSum(['payments as paid_paise' => fn ($payments) => $payments->active()], 'amount_paise');
    }

    /**
     * Needs withPaid() or loadPaid() first. The sum is null when there are no payments.
     */
    public function paidPaise(): int
    {
        return (int) $this->paid_paise;
    }

    public function pendingPaise(): int
    {
        return $this->total_fee_paise - $this->paidPaise();
    }

    /**
     * Only students who still owe money. Use it after withPaid().
     *
     * @param  Builder<Student>  $query
     */
    public function scopeWithPending(Builder $query): void
    {
        $query->havingRaw('total_fee_paise > coalesce(paid_paise, 0)');
    }

    /**
     * Match any part of the name, or the start of the email or phone.
     *
     * @param  Builder<Student>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        // Treat % and _ as normal characters, not as LIKE wildcards.
        $term = addcslashes($term, '%_\\');

        $query->where(fn (Builder $query) => $query
            ->where('name', 'like', "%{$term}%")
            ->orWhere('email', 'like', "{$term}%")
            ->orWhere('phone', 'like', "{$term}%"));
    }
}
