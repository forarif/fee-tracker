<?php

namespace App\Support;

class Money
{
    /**
     * Turn paise into rupees with Indian commas, using whole numbers only: 12345650 becomes ₹1,23,456.50.
     */
    public static function format(int $paise): string
    {
        $rupees = preg_replace('/(?<=\d)(?=(\d\d)*\d{3}$)/', ',', (string) intdiv($paise, 100));

        return sprintf('₹%s.%02d', $rupees, $paise % 100);
    }
}
