<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Student $student): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Payment::class);

        return PaymentResource::collection($this->payments->listFor($student));
    }

    public function store(StorePaymentRequest $request, Student $student, #[CurrentUser] User $recorder): PaymentResource
    {
        Gate::authorize('create', Payment::class);

        return new PaymentResource(
            $this->payments->record($student, $recorder, $request->validated()),
        );
    }
}
