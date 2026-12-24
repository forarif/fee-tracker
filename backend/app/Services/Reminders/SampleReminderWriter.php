<?php

namespace App\Services\Reminders;

use App\Contracts\ReminderWriter;
use App\Enums\ReminderLanguage;

/**
 * Used when there is no API key, so the whole feature can be tried without an account. No AI is involved.
 */
class SampleReminderWriter implements ReminderWriter
{
    public function write(string $firstName, ReminderLanguage $language): ReminderReply
    {
        $template = match ($language) {
            ReminderLanguage::English => "Dear {$firstName},\n\nThis is a gentle reminder that a fee of {amount} is still pending. "
                ."Please pay it when you can. If you have already paid, please ignore this message.\n\nThank you,\nAccounts team",
            ReminderLanguage::Hindi => "प्रिय {$firstName},\n\nयह एक विनम्र अनुस्मारक है कि आपकी {amount} की फीस अभी बाकी है। "
                ."कृपया सुविधानुसार भुगतान करें। यदि आप भुगतान कर चुके हैं, तो कृपया इस संदेश पर ध्यान न दें।\n\nधन्यवाद,\nलेखा विभाग",
        };

        return new ReminderReply($template, isSample: true);
    }
}
