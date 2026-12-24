<?php

namespace App\Services;

use App\Models\Student;
use App\Support\Money;

class PendingFeesReport
{
    private const HEADINGS = ['Name', 'Email', 'Phone', 'Total fee (INR)', 'Paid (INR)', 'Pending (INR)'];

    /**
     * Write the CSV one row at a time, so a long list does not fill the memory.
     *
     * @param  resource  $output
     */
    public function write($output): void
    {
        // This mark tells Excel that the file is UTF-8, so Hindi names are readable.
        fwrite($output, "\u{FEFF}");
        fputcsv($output, self::HEADINGS, escape: '');

        foreach (Student::query()->withPaid()->withPending()->orderBy('name')->orderBy('id')->cursor() as $student) {
            fputcsv($output, [
                $this->safe($student->name),
                $this->safe($student->email),
                $this->safe($student->phone),
                Money::plain($student->total_fee_paise),
                Money::plain($student->paidPaise()),
                Money::plain($student->pendingPaise()),
            ], escape: '');
        }
    }

    /**
     * Excel runs a cell that starts with one of these signs as a formula. The quote makes it plain text.
     */
    private function safe(string $text): string
    {
        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }
}
