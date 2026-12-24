<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApplicationSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_is_up(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_tests_use_their_own_database(): void
    {
        $this->assertSame('fee_tracker_test', DB::connection()->getDatabaseName());
    }

    public function test_application_uses_indian_time(): void
    {
        $this->assertSame('Asia/Kolkata', now()->timezoneName);
    }
}
