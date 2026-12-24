<?php

namespace Tests\Unit;

use App\Enums\ReminderLanguage;
use App\Exceptions\ReminderFailed;
use App\Services\Reminders\ReminderTemplate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReminderTemplateTest extends TestCase
{
    public function test_the_app_puts_in_the_amount(): void
    {
        $this->assertSame(
            'Dear Ravi, a fee of ₹12,500.50 is pending. Someone may often attend.',
            ReminderTemplate::fill(' Dear Ravi, a fee of {amount} is pending. Someone may often attend. ', ReminderLanguage::English, 1250050),
        );

        $this->assertSame(
            'प्रिय रवि, आपकी ₹12,500.50 की फीस बाकी है। आपके सौजन्य के लिए धन्यवाद।',
            ReminderTemplate::fill('प्रिय रवि, आपकी {amount} की फीस बाकी है। आपके सौजन्य के लिए धन्यवाद।', ReminderLanguage::Hindi, 1250050),
        );
    }

    #[DataProvider('unsafeTexts')]
    public function test_a_text_that_breaks_the_rules_is_rejected(?string $text, ReminderLanguage $language = ReminderLanguage::English): void
    {
        $this->expectException(ReminderFailed::class);

        ReminderTemplate::fill($text, $language, 1250050);
    }

    /**
     * @return array<string, array{0: ?string, 1?: ReminderLanguage}>
     */
    public static function unsafeTexts(): array
    {
        $hindi = ReminderLanguage::Hindi;

        return [
            'no text' => [null],
            'no amount' => ['Your fee is pending.'],
            'amount twice' => ['Pay {amount}. Again, {amount}.'],
            'a digit' => ['Pay {amount} within 7 days.'],
            'a number word' => ['Pay {amount} within seven days.'],
            'its own amount' => ['Pay {amount}, that is five thousand rupees.'],
            'a money sign' => ['Pay ₹{amount}.'],
            'another placeholder' => ['Dear {name}, pay {amount}.'],
            'a link' => ['Pay {amount} at www.example.com.'],
            'an email address' => ['Pay {amount} or write to me@example.com.'],
            'a Hindi digit' => ['कृपया {amount} का भुगतान ७ दिन में करें।', $hindi],
            'a Hindi number word' => ['कृपया {amount} यानी पाँच हज़ार का भुगतान करें।', $hindi],
            'English in place of Hindi' => ['Please pay {amount}.', $hindi],
            'too long' => ['{amount} '.str_repeat('a', 1500)],
        ];
    }
}
