<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Gate;

class CancelPaymentController extends Controller
{
    public function __invoke(CancelPaymentRequest $request, Payment $payment, PaymentService $payments): PaymentResource
    {
        Gate::authorize('cancel', $payment);

        return new PaymentResource(
            $payments->cancel($payment, $request->user(), $request->validated('reason')),
        );
    }
}
