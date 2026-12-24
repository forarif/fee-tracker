<?php

/*
 * Records one payment in its own PHP process. Used by ConcurrentPaymentTest.
 * Usage: php record-payment.php <student id> <user id> <paise>
 */

use App\Models\Student;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing')) {
    exit('This script is only for tests.');
}

[, $studentId, $userId, $paise] = $argv;

try {
    $app->make(PaymentService::class)->record(
        Student::findOrFail($studentId),
        User::findOrFail($userId),
        ['amount_paise' => (int) $paise, 'paid_on' => today()->toDateString(), 'method' => 'cash', 'request_id' => (string) Str::uuid()],
    );
    echo 'saved';
} catch (ValidationException) {
    echo 'rejected';
}
