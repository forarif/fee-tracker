<?php

namespace App\Exceptions;

use Exception;
use Throwable;

/**
 * The message is shown to staff, so it must be clear and must not contain technical details.
 */
class ReminderFailed extends Exception
{
    private function __construct(string $message, public readonly bool $canRetry, ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }

    /** A problem that may go away by itself, such as a timeout. The queue tries again. */
    public static function temporary(string $message, ?Throwable $previous = null): self
    {
        return new self($message, true, $previous);
    }

    /** A problem that a new try cannot solve, such as a wrong API key. */
    public static function permanent(string $message, ?Throwable $previous = null): self
    {
        return new self($message, false, $previous);
    }
}
