<?php

return [

    // Leave the key empty to use a sample text. The app never calls the API without a key.
    'api_key' => env('ANTHROPIC_API_KEY'),

    'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-6'),

    // Seconds to wait for one answer. Keep it below the job's own timeout.
    'timeout' => 45,

    // Drafts that one user can ask for in one day.
    'daily_limit' => (int) env('REMINDER_DAILY_LIMIT', 20),

    // US cents per million tokens, used to log the cost of each draft. Checked in December 2026 on
    // https://platform.claude.com/docs/en/about-claude/pricing
    'prices' => [
        'claude-opus-5-6' => ['input' => 400, 'output' => 2000],
        'claude-sonnet-5-6' => ['input' => 200, 'output' => 1000],
        'claude-haiku-5-5' => ['input' => 10, 'output' => 50],
    ],

];
