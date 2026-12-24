<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Strict, because PHP would read true as 1.
            'amount_paise' => ['required', 'integer:strict', 'min:1'],
            // "today" is in Indian time, set in config/app.php. The oldest date stops a half-typed year such as 0202.
            'paid_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            // The app makes one ID per payment and sends the same ID when it tries again.
            'request_id' => ['required', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['amount_paise' => 'amount', 'paid_on' => 'payment date'];
    }
}
