<?php

namespace App\Contracts;

use App\Enums\ReminderLanguage;
use App\Exceptions\ReminderFailed;
use App\Services\Reminders\ReminderReply;

/**
 * Writes the text of a fee reminder with {amount} where the money goes.
 * It gets only a first name and a language: no amount, email or phone.
 */
interface ReminderWriter
{
    /**
     * @throws ReminderFailed
     */
    public function write(string $firstName, ReminderLanguage $language): ReminderReply;
}
