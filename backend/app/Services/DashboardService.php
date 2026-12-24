<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Student;

class DashboardService
{
    /**
     * @return array{total_students: int, collected_this_month_paise: int, total_pending_paise: int}
     */
    public function summary(): array
    {
        // A date range can use the index on paid_on. MONTH(paid_on) could not.
        $collectedThisMonth = Payment::active()->whereBetween('paid_on', [
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        ])->sum('amount_paise');

        return [
            'total_students' => Student::count(),
            'collected_this_month_paise' => (int) $collectedThisMonth,
            'total_pending_paise' => (int) Student::sum('total_fee_paise') - (int) Payment::active()->sum('amount_paise'),
        ];
    }
}
