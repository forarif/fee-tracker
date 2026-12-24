<?php

namespace App\Mail;

use App\Models\Payment;
use App\Support\Money;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PaymentReceiptMail extends Mailable
{
    public function __construct(private readonly Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Payment receipt '.$this->payment->receiptNumber());
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-receipt', with: [
            'studentName' => $this->payment->student->name,
            'receiptNumber' => $this->payment->receiptNumber(),
            'amount' => Money::format($this->payment->amount_paise),
            'paidOn' => $this->payment->paid_on->format('d M Y'),
            'method' => $this->payment->method->label(),
            'pending' => Money::format($this->payment->pendingAfterPaise()),
        ]);
    }
}
