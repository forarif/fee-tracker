<?php

namespace App\Services\Reminders;

final readonly class ReminderReply
{
    /**
     * @param  ?string  $template  Null when the AI answered without a usable text. The tokens still cost money.
     */
    public function __construct(
        public ?string $template,
        public ?string $model = null,
        public int $inputTokens = 0,
        public int $outputTokens = 0,
        public bool $isSample = false,
    ) {}

    /**
     * The cost in millionths of a US dollar, rounded up. Null when the price of the model is not known.
     */
    public function costMicroUsd(): ?int
    {
        if ($this->isSample) {
            return 0;
        }

        $price = config('reminders.prices')[$this->model] ?? null;

        // The price is in cents per million tokens, and a cent is 10,000 micro-dollars.
        return $price === null ? null : intdiv(
            $this->inputTokens * $price['input'] + $this->outputTokens * $price['output'] + 99,
            100,
        );
    }
}
