<?php

namespace App\Services\Reminders;

use App\Enums\ReminderLanguage;
use App\Exceptions\ReminderFailed;
use App\Support\Money;

/**
 * Checks the text from the AI, then puts in the amount. The prompt asks for these rules, but only this code enforces them.
 */
class ReminderTemplate
{
    private const PLACEHOLDER = '{amount}';

    private const MAX_LENGTH = 1500;

    /** Hindi letters with a dot below can be stored in two ways, so both are listed. */
    private const NUMBER_WORDS = 'two|three|four|five|six|seven|eight|nine|ten|twenty|thirty|fifty|hundred|thousand|lakh|crore'
        .'|तीन|पाँच|पांच|दस|सौ|ह(?:ज\x{093C}?|\x{095B})ार|लाख|करो(?:ड\x{093C}?|\x{095C})';

    /**
     * @throws ReminderFailed
     */
    public static function fill(?string $template, ReminderLanguage $language, int $amountPaise): string
    {
        $template = trim((string) $template);

        if (! self::isSafe($template, $language)) {
            throw ReminderFailed::temporary('The AI wrote a text that did not pass our checks. Please try again.');
        }

        return str_replace(self::PLACEHOLDER, Money::format($amountPaise), $template);
    }

    private static function isSafe(string $template, ReminderLanguage $language): bool
    {
        $words = self::NUMBER_WORDS;
        // Everything except the placeholder must be free of numbers, money signs, links and other placeholders.
        $rest = str_replace(self::PLACEHOLDER, '', $template);

        return substr_count($template, self::PLACEHOLDER) === 1
            && mb_strlen($template) <= self::MAX_LENGTH
            && preg_match('/[\p{N}\p{Sc}{}<>@]|https?:|www\./iu', $rest) === 0
            && preg_match("/(?<![\p{L}\p{M}])(?:{$words})(?![\p{L}\p{M}])/iu", $rest) === 0
            && ($language !== ReminderLanguage::Hindi || preg_match('/\p{Devanagari}/u', $rest) === 1);
    }
}
