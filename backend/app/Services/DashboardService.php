<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Student;

class DashboardService
{
    private const CHART_MONTHS = 12;

    /**
     * @return array{total_students: int, collected_this_month_paise: int, total_pending_paise: int, monthly_collection: list<array{month: string, amount_paise: int}>}
     */
    public function summary(): array
    {
        $months = $this->monthlyCollection();

        return [
            'total_students' => Student::count(),
            'collected_this_month_paise' => $months[self::CHART_MONTHS - 1]['amount_paise'],
            'total_pending_paise' => (int) Student::sum('total_fee_paise') - (int) Payment::active()->sum('amount_paise'),
            'monthly_collection' => $months,
        ];
    }

    /**
     * The last 12 months, oldest first. A month without payments is included with 0.
     *
     * @return list<array{month: string, amount_paise: int}>
     */
    private function monthlyCollection(): array
    {
        $start = now()->startOfMonth()->subMonths(self::CHART_MONTHS - 1);

        // The date range can use the index on paid_on.
        $totals = Payment::active()
            ->whereBetween('paid_on', [$start->toDateString(), now()->endOfMonth()->toDateString()])
            ->selectRaw("DATE_FORMAT(paid_on, '%Y-%m') as month, SUM(amount_paise) as total")
            ->groupBy('month')
            ->toBase()
            ->pluck('total', 'month');

        return array_map(function (int $offset) use ($start, $totals) {
            $month = $start->copy()->addMonths($offset)->format('Y-m');

            return ['month' => $month, 'amount_paise' => (int) ($totals[$month] ?? 0)];
        }, range(0, self::CHART_MONTHS - 1));
    }
}
