<?php

namespace Tests\Unit;

use App\Support\FirstName;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class FirstNameTest extends TestCase
{
    #[TestWith(['Ravi Kumar', 'Ravi'])]
    #[TestWith(['  Dr. Asha   Rao', 'Asha'])]
    #[TestWith(['आशा वर्मा', 'आशा'])]
    #[TestWith(['ravi@example.com 9876543210', 'ravi'])]
    #[TestWith(['9876543210', 'Student'])]
    public function test_only_the_first_name_is_used(string $fullName, string $expected): void
    {
        $this->assertSame($expected, FirstName::from($fullName));
    }
}
