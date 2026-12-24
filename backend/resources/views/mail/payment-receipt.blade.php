<x-mail::message>
# Payment received

Dear {{ $studentName }},

Thank you. We have received your payment.

<x-mail::table>
| | |
|:--|--:|
| Receipt number | {{ $receiptNumber }} |
| Amount paid | {{ $amount }} |
| Payment date | {{ $paidOn }} |
| Method | {{ $method }} |
| Balance after this payment | {{ $pending }} |
</x-mail::table>

Regards,<br>
{{ config('app.name') }}
</x-mail::message>
