<?php

namespace App\Models;

use App\Enums\ReminderLanguage;
use App\Enums\ReminderStatus;
use App\Services\Reminders\ReminderReply;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Student $student
 */
#[Fillable([
    'student_id', 'requested_by', 'approved_by', 'approved_at', 'language', 'status', 'amount_paise', 'body', 'error',
])]
class ReminderDraft extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'language' => ReminderLanguage::class,
            'status' => ReminderStatus::class,
            'amount_paise' => 'integer',
            'is_sample' => 'boolean',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cost_micro_usd' => 'integer',
            'approved_at' => 'datetime',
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
     * Add the tokens and cost of one try to the totals of this draft.
     */
    public function logUsage(ReminderReply $reply): void
    {
        $cost = $reply->costMicroUsd();

        $this->forceFill([
            'is_sample' => $reply->isSample,
            'model' => $reply->model,
            'input_tokens' => $this->input_tokens + $reply->inputTokens,
            'output_tokens' => $this->output_tokens + $reply->outputTokens,
            'cost_micro_usd' => $cost === null || $this->cost_micro_usd === null ? null : $this->cost_micro_usd + $cost,
        ])->save();
    }
}
