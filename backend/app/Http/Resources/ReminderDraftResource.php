<?php

namespace App\Http\Resources;

use App\Models\ReminderDraft;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ReminderDraft
 */
class ReminderDraftResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'language' => $this->language,
            'amount_paise' => $this->amount_paise,
            'body' => $this->body,
            'error' => $this->error,
            'is_sample' => $this->is_sample,
            'input_tokens' => $this->input_tokens,
            'output_tokens' => $this->output_tokens,
            'cost_micro_usd' => $this->cost_micro_usd,
        ];
    }
}
