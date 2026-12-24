<?php

namespace App\Enums;

enum AuditAction: string
{
    case PaymentCancelled = 'payment.cancelled';
}
