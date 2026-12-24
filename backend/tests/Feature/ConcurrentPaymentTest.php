<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Two people pay the full fee of the same student at the same moment, in two real PHP processes.
 * If the row lock in PaymentService is removed, both payments are saved and this test fails.
 */
class ConcurrentPaymentTest extends TestCase
{
    use DatabaseTruncation;

    private const MAX_WAIT_SECONDS = 30;

    protected function tearDown(): void
    {
        // The other tests expect empty tables. They roll back their data, but this one must really save it.
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    public function test_two_payments_at_the_same_moment_cannot_both_use_the_same_balance(): void
    {
        $student = Student::factory()->create(['total_fee_paise' => 100000]);
        $user = User::factory()->create();

        // Hold the lock on the student, so both processes arrive and wait at the same point.
        DB::beginTransaction();
        Student::lockForUpdate()->findOrFail($student->id);

        $processes = array_map(function () use ($student, $user) {
            $process = new Process(
                [PHP_BINARY, base_path('tests/Support/record-payment.php'), (string) $student->id, (string) $user->id, '100000'],
                timeout: self::MAX_WAIT_SECONDS,
            );
            $process->start();

            return $process;
        }, [1, 2]);

        $this->waitUntilBothAreBlocked();

        // Let both go at once.
        DB::commit();

        $results = array_map(function (Process $process) {
            $process->wait();

            return $process->getOutput().$process->getErrorOutput();
        }, $processes);
        sort($results);

        $this->assertSame(['rejected', 'saved'], $results);
        $this->assertSame(100000, (int) Payment::sum('amount_paise'));
    }

    /**
     * Ask MySQL how many transactions wait for a lock in the test database.
     */
    private function waitUntilBothAreBlocked(): void
    {
        $deadline = microtime(true) + self::MAX_WAIT_SECONDS;

        do {
            usleep(50_000);
            $waiting = DB::scalar('
                SELECT COUNT(DISTINCT waits.REQUESTING_ENGINE_TRANSACTION_ID)
                FROM performance_schema.data_lock_waits waits
                JOIN performance_schema.data_locks locks ON locks.ENGINE_LOCK_ID = waits.REQUESTING_ENGINE_LOCK_ID
                WHERE locks.OBJECT_SCHEMA = DATABASE()
            ');
        } while ($waiting < 2 && microtime(true) < $deadline);

        $this->assertSame(2, $waiting, 'Both payments should be waiting for the lock.');
    }
}
