<?php

namespace Tests\Fakes;

use App\Contracts\ReminderWriter;
use App\Enums\ReminderLanguage;
use App\Exceptions\ReminderFailed;
use App\Services\Reminders\ReminderReply;

/**
 * Stands in for the AI. It returns the prepared answers in order and remembers what it was given.
 */
class FakeReminderWriter implements ReminderWriter
{
    /** @var list<array{string, ReminderLanguage}> */
    public array $calls = [];

    /** @var list<ReminderReply|ReminderFailed> */
    private array $answers;

    public function __construct(ReminderReply|ReminderFailed ...$answers)
    {
        $this->answers = array_values($answers);
    }

    public function write(string $firstName, ReminderLanguage $language): ReminderReply
    {
        $this->calls[] = [$firstName, $language];
        $answer = array_shift($this->answers) ?? throw new \LogicException('The fake has no more answers.');

        return $answer instanceof ReminderFailed ? throw $answer : $answer;
    }
}
