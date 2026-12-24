<?php

namespace App\Support;

class Money
{
    /**
     * A plain number for spreadsheets: 12345650 becomes 123456.50.
     */
    public static function plain(int $paise): string
    {
        return sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }

    /**
     * Turn paise into rupees with Indian commas, using whole numbers only: 12345650 becomes ₹1,23,456.50.
     */
    public static function format(int $paise): string
    {
        $rupees = preg_replace('/(?<=\d)(?=(\d\d)*\d{3}$)/', ',', (string) intdiv($paise, 100));

        return sprintf('₹%s.%02d', $rupees, $paise % 100);
    }
}
