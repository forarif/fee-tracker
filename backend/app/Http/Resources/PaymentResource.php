<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cancellation = $this->cancelled_at === null ? null : $this->cancellation;

        return [
            'id' => $this->id,
            'amount_paise' => $this->amount_paise,
            'paid_on' => $this->paid_on->toDateString(),
            'method' => $this->method,
            'recorded_by' => $this->recorder->name,
            'cancellation' => $cancellation === null ? null : [
                'cancelled_by' => $cancellation->user->name,
                'cancelled_at' => $cancellation->created_at->toIso8601String(),
                'reason' => $cancellation->reason,
            ],
        ];
    }
}
