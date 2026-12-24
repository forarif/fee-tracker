<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\PendingFeesReport;
use Illuminate\Support\Facades\Gate;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PendingFeesReportController extends Controller
{
    public function __invoke(PendingFeesReport $report): StreamedResponse
    {
        Gate::authorize('viewAny', Student::class);

        return response()->streamDownload(
            fn () => $report->write(new SplFileObject('php://output', 'w')),
            'pending-fees-'.today()->toDateString().'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
