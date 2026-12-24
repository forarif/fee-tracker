<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Gate;

class CancelPaymentController extends Controller
{
    public function __invoke(
        CancelPaymentRequest $request,
        Payment $payment,
        PaymentService $payments,
        #[CurrentUser] User $admin,
    ): PaymentResource {
        Gate::authorize('cancel', $payment);

        return new PaymentResource(
            $payments->cancel($payment, $admin, $request->validated('reason')),
        );
    }
}
