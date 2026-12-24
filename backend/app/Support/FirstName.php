<?php

namespace App\Support;

class FirstName
{
    private const TITLES = ['mr', 'mrs', 'ms', 'dr', 'prof', 'shri', 'smt', 'kumari'];

    /**
     * The only personal detail that is sent to the AI: "Dr. Ravi Kumar" becomes "Ravi".
     */
    public static function from(string $fullName): string
    {
        // Keep letters only, so nothing else that was typed in the name field can be sent.
        $words = preg_split('/\s+/u', trim((string) preg_replace("/[^\p{L}\p{M}\s'-]+/u", ' ', $fullName))) ?: [];

        foreach ($words as $word) {
            if ($word !== '' && ! in_array(mb_strtolower($word), self::TITLES, true)) {
                return mb_substr($word, 0, 40);
            }
        }

        return 'Student';
    }
}
